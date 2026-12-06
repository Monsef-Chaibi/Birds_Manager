<?php

namespace App\Http\Controllers;

use App\Models\Bird;
use App\Models\Cage;
use App\Services\QrCodeRenderer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QrCodeController extends Controller
{
    public function index(Request $request)
    {
        return view('qr-codes.index', [
            'birds' => Bird::query()->when($request->search, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', "%{$search}%")->orWhere('ring_number', 'like', "%{$search}%")))->when($request->species, fn ($query, $species) => $query->where('species', $species))->orderBy('name')->get(),
            'cages' => Cage::query()->with('currentBirds:id,name,ring_number')->when($request->search, fn ($query, $search) => $query->where('name', 'like', "%{$search}%"))->orderBy('name')->get(),
            'species' => Bird::query()->select('species')->distinct()->orderBy('species')->pluck('species'),
        ]);
    }

    public function scanBird(string $token)
    {
        $bird = Bird::with([
            'fatherBird:id,name,ring_number,species',
            'motherBird:id,name,ring_number,species',
            'currentCage.activities' => fn ($query) => $query->latest('starts_at')->limit(10),
            'currentCage.feedingPrograms.items.food',
            'activities' => fn ($query) => $query->latest('starts_at')->limit(10),
            'notes' => fn ($query) => $query->latest('recorded_at')->limit(10),
            'feedingPrograms.items.food',
        ])->where('qr_token', $token)->whereNull('qr_revoked_at')->first();
        abort_if(! $bird, 404, __('Bird not found.'));

        $activities = $bird->activities
            ->merge($bird->currentCage->flatMap(fn (Cage $cage) => $cage->activities))
            ->unique('id')
            ->sortByDesc('starts_at')
            ->take(10)
            ->values();
        $feedingPrograms = $bird->feedingPrograms
            ->merge($bird->currentCage->flatMap(fn (Cage $cage) => $cage->feedingPrograms))
            ->unique('id')
            ->sortBy('starts_on')
            ->values();

        return view('qr-codes.bird', compact('bird', 'activities', 'feedingPrograms'));
    }

    public function scanCage(string $token)
    {
        $cage = Cage::with(['currentBirds', 'activities' => fn ($query) => $query->latest('starts_at')->limit(10), 'notes' => fn ($query) => $query->latest('recorded_at')->limit(10), 'feedingPrograms.items.food', 'feedingPrograms.occurrences' => fn ($query) => $query->latest('scheduled_for')->limit(10)])->where('qr_token', $token)->whereNull('qr_revoked_at')->first();
        abort_if(! $cage, 404, __('Cage not found.'));

        return view('qr-codes.cage', compact('cage'));
    }

    public function image(string $type, string $token, QrCodeRenderer $renderer)
    {
        [$url, $filename, $model] = $this->target($type, $token);

        $result = $renderer->pngWithLabel($url, $this->qrDetails($model));

        return response($result, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "attachment; filename=\"{$filename}.png\"",
        ]);
    }

    public function birdImage(string $token, QrCodeRenderer $renderer)
    {
        return $this->image('bird', $token, $renderer);
    }

    public function cageImage(string $token, QrCodeRenderer $renderer)
    {
        return $this->image('cage', $token, $renderer);
    }

    public function svg(string $type, string $token, QrCodeRenderer $renderer)
    {
        [$url, $filename, $model] = $this->target($type, $token);

        $result = $renderer->svgWithLabel($url, $this->qrDetails($model));

        return response($result, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}.svg\"",
        ]);
    }

    private function qrDetails(Bird|Cage $model): array
    {
        $isBird = $model instanceof Bird;

        return [
            'siteName' => config('app.name', 'Bird Manager'),
            'name' => $model->name,
            'ring' => $isBird ? $model->ring_number : null,
            'birds' => $model instanceof Cage ? $this->cageLabelBirdNames($model) : [],
        ];
    }

    public function birdSvg(string $token, QrCodeRenderer $renderer)
    {
        return $this->svg('bird', $token, $renderer);
    }

    public function cageSvg(string $token, QrCodeRenderer $renderer)
    {
        return $this->svg('cage', $token, $renderer);
    }

    public function pdf(Request $request, QrCodeRenderer $renderer)
    {
        $size = $request->string('size')->value();
        abort_unless(in_array($size, ['small', 'medium', 'large'], true), 422);
        $birds = Bird::whereIn('id', $this->ids($request->input('birds')))->get();
        $cages = $this->cagesWithQrLabelBirds()->whereIn('id', $this->ids($request->input('cages')))->get();
        abort_if($birds->isEmpty() && $cages->isEmpty(), 422, __('Select at least one bird or cage.'));
        $labels = $birds->map(fn (Bird $bird) => $this->label($bird, $renderer, $size))->values()->all();
        $labels = array_merge($labels, $cages->map(fn (Cage $cage) => $this->label($cage, $renderer, $size))->values()->all());

        return Pdf::loadView('qr-codes.pdf', compact('labels', 'size'))->setPaper('a4')->download('bird-manager-qr-labels.pdf');
    }

    public function regenerate(string $type, int $id)
    {
        $model = $type === 'bird' ? Bird::findOrFail($id) : Cage::findOrFail($id);
        $model->update(['qr_token' => Str::random(48), 'qr_revoked_at' => null]);

        return back()->with('success', __('QR code regenerated. Existing labels are now revoked.'));
    }

    private function target(string $type, string $token): array
    {
        abort_unless(in_array($type, ['bird', 'cage'], true), 404);

        $model = $type === 'bird'
            ? Bird::where('qr_token', $token)->whereNull('qr_revoked_at')->firstOrFail()
            : $this->cagesWithQrLabelBirds()->where('qr_token', $token)->whereNull('qr_revoked_at')->firstOrFail();

        return [
            $model->qrUrl(),
            Str::slug($model->name),
            $model,
        ];
    }

    private function ids(mixed $ids): array
    {
        return collect(is_array($ids) ? $ids : explode(',', (string) $ids))->filter(fn ($id) => is_numeric($id))->map(fn ($id): int => (int) $id)->values()->all();
    }

    private function label(Bird|Cage $model, QrCodeRenderer $renderer, string $size): array
    {
        $isBird = $model instanceof Bird;

        return [
            'dataUri' => $renderer->png($model->qrUrl(), 500)->getDataUri(),
            'name' => $model->name,
            'ring' => $model instanceof Bird ? $model->ring_number : null,
            'species' => $isBird ? $model->species : __('Cage'),
            'size' => $size,
            'siteName' => config('app.name', 'Bird Manager'),
            'type' => $isBird ? 'bird' : 'cage',
            'birds' => $model instanceof Cage ? $this->cageLabelBirdNames($model) : [],
        ];
    }

    private function cagesWithQrLabelBirds(): Builder
    {
        return Cage::query()->with([
            'currentBirds' => fn ($query) => $query->orderByPivot('assigned_at')->orderBy('birds.id'),
            'breedingPairs' => fn ($query) => $query->whereNull('ended_at')->latest('started_at')->with([
                'maleBird:id,name,ring_number',
                'femaleBird:id,name,ring_number',
            ]),
        ]);
    }

    private function cageLabelBirdNames(Cage $cage): array
    {
        $breedingPair = $cage->breedingPairs->first();
        $birds = $breedingPair
            ? collect([$breedingPair->maleBird, $breedingPair->femaleBird])->filter()
            : $cage->currentBirds->take(2);

        return $birds
            ->map(fn (Bird $bird): string => $bird->name ?: ($bird->ring_number ?: __('Unnamed bird')))
            ->values()
            ->all();
    }
}
