<script>
    window.eggForm = (cageBirds, cageOptions, incubationSettings, cageId, species, layingDate, incubationStartDate, fatherBirdId, motherBirdId, startDateCustomized, isEditing) => ({
        cageBirds,
        cageOptions,
        settings: incubationSettings,
        cageId,
        species,
        layingDate,
        incubationStartDate,
        fatherBirdId,
        motherBirdId,
        startDateCustomized,
        isEditing,
        preview: null,
        cageSearch: '',
        cagePickerOpen: false,
        fatherSearch: '',
        motherSearch: '',
        fatherPickerOpen: false,
        motherPickerOpen: false,
        get birds() {
            return this.cageBirds[this.cageId] ?? [];
        },
        get filteredCages() {
            const term = this.cageSearch.trim().toLowerCase();

            return this.cageOptions.filter(cage => `${cage.name} ${cage.birds.map(bird => `${bird.name} ${bird.ringNumber}`).join(' ')}`.toLowerCase().includes(term));
        },
        get selectedCage() {
            return this.cageOptions.find(cage => cage.id === this.cageId) ?? null;
        },
        get males() {
            return this.birds.filter(bird => bird.gender === 'Male');
        },
        get females() {
            return this.birds.filter(bird => bird.gender === 'Female');
        },
        get selectedFather() {
            return this.males.find(bird => bird.id === this.fatherBirdId) ?? null;
        },
        get selectedMother() {
            return this.females.find(bird => bird.id === this.motherBirdId) ?? null;
        },
        get filteredMales() {
            const term = this.fatherSearch.trim().toLowerCase();

            return this.males.filter(bird => `${bird.name} ${bird.ringNumber} ${bird.species}`.toLowerCase().includes(term));
        },
        get filteredFemales() {
            const term = this.motherSearch.trim().toLowerCase();

            return this.females.filter(bird => `${bird.name} ${bird.ringNumber} ${bird.species}`.toLowerCase().includes(term));
        },
        get manualParentSelection() {
            return !(this.birds.length === 2 && this.males.length === 1 && this.females.length === 1);
        },
        get selectedPair() {
            const father = this.selectedFather;
            const mother = this.selectedMother;
            return father && mother ? { father, mother } : null;
        },
        init() {
            if (!this.isEditing) {
                if (!this.manualParentSelection) {
                    this.autoSelectSinglePair();
                } else {
                    this.syncSpeciesFromParents(false);
                }
            }
            this.calculate();
        },
        changeCage() {
            this.fatherBirdId = '';
            this.motherBirdId = '';
            this.species = '';
            this.fatherSearch = '';
            this.motherSearch = '';
            if (!this.manualParentSelection) {
                this.autoSelectSinglePair();
            }
            this.calculate();
        },
        selectCage(cage) {
            this.cageId = cage.id;
            this.cageSearch = '';
            this.cagePickerOpen = false;
            this.changeCage();
        },
        autoSelectSinglePair() {
            this.fatherBirdId = this.males[0]?.id ?? '';
            this.motherBirdId = this.females[0]?.id ?? '';
            this.syncSpeciesFromParents();
        },
        parentsChanged() {
            this.syncSpeciesFromParents();
        },
        selectFather(bird) {
            this.fatherBirdId = bird?.id ?? '';
            this.fatherSearch = '';
            this.fatherPickerOpen = false;
            this.parentsChanged();
        },
        selectMother(bird) {
            this.motherBirdId = bird?.id ?? '';
            this.motherSearch = '';
            this.motherPickerOpen = false;
            this.parentsChanged();
        },
        syncSpeciesFromParents(resetCrossSpecies = true) {
            if (!this.selectedPair) {
                return;
            }
            if (this.selectedPair.father.species === this.selectedPair.mother.species) {
                this.species = this.selectedPair.father.species;
            } else if (resetCrossSpecies) {
                this.species = '';
            }
            this.calculate();
        },
        changeLayingDate() {
            if (!this.startDateCustomized) {
                this.incubationStartDate = this.layingDate;
            }
            this.calculate();
        },
        calculate() {
            const setting = this.settings[this.species];
            if (!setting || !this.incubationStartDate) {
                this.preview = null;
                return;
            }
            const dateAtOffset = days => {
                const date = new Date(`${this.incubationStartDate}T00:00:00Z`);
                date.setUTCDate(date.getUTCDate() + days);
                return date.toISOString().slice(0, 10);
            };
            const midpoint = Math.floor((setting.minimum_days + setting.maximum_days + 1) / 2);
            this.preview = {
                minimum: dateAtOffset(setting.minimum_days),
                estimated: dateAtOffset(midpoint),
                maximum: dateAtOffset(setting.maximum_days),
            };
        },
    });
</script>
