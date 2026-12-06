(() => {
    // Panneau utilisateur (flottant)
    const userChip = document.getElementById("user-chip");
    const userChipToggle = document.getElementById("user-chip-toggle");

    const closeUserChip = () => {
        if (!userChip || !userChipToggle) return;
        userChip.classList.remove("is-open");
        userChipToggle.setAttribute("aria-expanded", "false");
    };

    if (userChip && userChipToggle) {
        userChipToggle.addEventListener("click", (event) => {
            event.stopPropagation();
            const isOpen = userChip.classList.contains("is-open");
            closeDockGroups();
            if (isOpen) {
                closeUserChip();
            } else {
                userChip.classList.add("is-open");
                userChipToggle.setAttribute("aria-expanded", "true");
            }
        });
    }

    // Dock : groupes / popovers
    const dockGroups = Array.from(document.querySelectorAll(".dock-group"));

    const closeDockGroups = () => {
        dockGroups.forEach((group) => {
            group.classList.remove("is-open");
            const toggle = group.querySelector("[data-dock-toggle]");
            if (toggle) toggle.setAttribute("aria-expanded", "false");
        });
    };

    dockGroups.forEach((group) => {
        const toggle = group.querySelector("[data-dock-toggle]");
        if (!toggle) return;

        toggle.addEventListener("click", (event) => {
            event.stopPropagation();
            const isOpen = group.classList.contains("is-open");
            closeDockGroups();
            closeUserChip();
            if (!isOpen) {
                group.classList.add("is-open");
                toggle.setAttribute("aria-expanded", "true");
            }
        });
    });

    document.addEventListener("click", (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        if (userChip && !userChip.contains(target)) {
            closeUserChip();
        }
        if (!target.closest(".dock-group")) {
            closeDockGroups();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            closeUserChip();
            closeDockGroups();
        }
    });

    // Filtrage des catégories selon le type de transaction.
    document.querySelectorAll("[data-transaction-form]").forEach((form) => {
        const type = form.querySelector("[data-transaction-type]");
        const category = form.querySelector("[data-transaction-category]");

        if (!type || !category) {
            return;
        }

        const filtrerCategories = () => {
            let selectionMasquee = false;

            category.querySelectorAll("option[data-category-type]").forEach((option) => {
                const masquee = option.dataset.categoryType !== type.value;
                option.hidden = masquee;
                option.disabled = masquee;
                if (masquee && option.selected) {
                    selectionMasquee = true;
                }
            });

            if (selectionMasquee) {
                category.value = "";
            }
        };

        type.addEventListener("change", filtrerCategories);
        filtrerCategories();
    });
})();

    // Stepper pour formulaires longs (modals)
    document.querySelectorAll("[data-stepper]").forEach((form) => {
        const steps = Array.from(form.querySelectorAll("[data-step]"));
        const buttons = Array.from(form.querySelectorAll("[data-stepper-btn]"));
        if (steps.length === 0) return;

        let current = 0;

        const show = (index) => {
            current = Math.max(0, Math.min(index, steps.length - 1));
            steps.forEach((step, i) => {
                step.classList.toggle("is-active", i === current);
            });
            buttons.forEach((btn, i) => {
                btn.classList.toggle("is-active", i === current);
                btn.classList.toggle("is-done", i < current);
            });
        };

        const validateStep = (index) => {
            const fields = Array.from(steps[index].querySelectorAll("input, select, textarea"));
            for (const field of fields) {
                if (!field.checkValidity()) {
                    field.reportValidity();
                    return false;
                }
            }
            return true;
        };

        form.querySelectorAll("[data-step-next]").forEach((btn) => {
            btn.addEventListener("click", () => {
                if (validateStep(current)) show(current + 1);
            });
        });
        form.querySelectorAll("[data-step-prev]").forEach((btn) => {
            btn.addEventListener("click", () => show(current - 1));
        });
        buttons.forEach((btn, index) => {
            btn.addEventListener("click", () => {
                if (index < current || validateStep(current)) show(index);
            });
        });

        form.addEventListener("submit", (event) => {
            for (let i = 0; i < steps.length; i++) {
                const fields = Array.from(steps[i].querySelectorAll("input, select, textarea"));
                for (const field of fields) {
                    if (!field.checkValidity()) {
                        event.preventDefault();
                        show(i);
                        field.reportValidity();
                        return;
                    }
                }
            }
        });

        // Si des erreurs serveur sont présentes, ouvrir l'étape qui contient une erreur
        const errorStepIndex = steps.findIndex((step) => step.querySelector(".error"));
        show(errorStepIndex >= 0 ? errorStepIndex : 0);
    });
