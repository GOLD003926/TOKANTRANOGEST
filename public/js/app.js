(() => {
    // ------------------------------------------------------------
    // Panneau utilisateur (flottant)
    // ------------------------------------------------------------
    const userChip = document.getElementById("user-chip");
    const userChipToggle = document.getElementById("user-chip-toggle");

    const closeUserChip = () => {
        if (!userChip || !userChipToggle) return;
        userChip.classList.remove("is-open");
        userChipToggle.setAttribute("aria-expanded", "false");
    };

    // ------------------------------------------------------------
    // Dock : groupes / popovers
    // ------------------------------------------------------------
    const dockGroups = Array.from(document.querySelectorAll(".dock-group"));

    const closeDockGroups = () => {
        dockGroups.forEach((group) => {
            group.classList.remove("is-open");
            const toggle = group.querySelector("[data-dock-toggle]");
            if (toggle) toggle.setAttribute("aria-expanded", "false");
        });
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

    // ------------------------------------------------------------
    // Filtrage des catégories selon le type de transaction
    // ------------------------------------------------------------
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

    // ------------------------------------------------------------
    // Stepper pour formulaires longs (modals)
    // ------------------------------------------------------------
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

    // ------------------------------------------------------------
    // Recherche : attendre une courte pause avant de filtrer
    // ------------------------------------------------------------
    document.querySelectorAll("form[data-live-search]").forEach((form) => {
        const champ = form.querySelector('input[type="search"]');
        if (!champ) return;

        let minuterie = null;
        let derniereValeur = champ.value;

        champ.addEventListener("input", () => {
            window.clearTimeout(minuterie);
            minuterie = window.setTimeout(() => {
                if (champ.value === derniereValeur) return;
                derniereValeur = champ.value;
                if (typeof form.requestSubmit === "function") {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }, 450);
        });
    });

    // ------------------------------------------------------------
    // Protection contre le double envoi et retour visuel
    // ------------------------------------------------------------
    const restaurerBoutons = (form) => {
        delete form.dataset.submitting;
        form.removeAttribute("aria-busy");

        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((bouton) => {
            bouton.disabled = false;
            bouton.removeAttribute("aria-busy");
            if (bouton.dataset.labelInitial !== undefined) {
                bouton.textContent = bouton.dataset.labelInitial;
                delete bouton.dataset.labelInitial;
            }
        });
    };

    document.querySelectorAll("form").forEach((form) => {
        const methode = (form.getAttribute("method") || "get").toLowerCase();
        if (methode !== "post") return;

        form.addEventListener("submit", (event) => {
            if (event.defaultPrevented) return;

            if (form.dataset.submitting === "1") {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = "1";
            form.setAttribute("aria-busy", "true");

            const submitter = event.submitter;
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((bouton) => {
                if (bouton === submitter) {
                    bouton.dataset.labelInitial = bouton.textContent ?? "";
                    bouton.setAttribute("aria-busy", "true");
                    const libelle = bouton.dataset.loadingLabel;
                    bouton.textContent = libelle || (bouton.dataset.labelInitial || "Envoi") + "…";
                } else {
                    bouton.disabled = true;
                }
            });

            // Si un autre gestionnaire annule finalement l'envoi (confirmation),
            // on remet les boutons dans leur état normal.
            window.setTimeout(() => {
                if (event.defaultPrevented) {
                    restaurerBoutons(form);
                }
            }, 0);
        });
    });

    // ------------------------------------------------------------
    // Perte de connexion : bandeau, conservation des saisies, nouvel essai
    // ------------------------------------------------------------
    const offlineBanner = document.getElementById("offline-banner");
    const offlineMessage = document.getElementById("offline-message");
    const offlineRetry = document.getElementById("offline-retry");
    let derniereSoumission = null;

    const messagesReseau = offlineBanner
        ? {
            offline: offlineBanner.dataset.messageOffline || "Vous êtes hors ligne.",
            failed: offlineBanner.dataset.messageFailed || "L'envoi a échoué.",
            online: offlineBanner.dataset.messageOnline || "Connexion rétablie.",
            sending: offlineBanner.dataset.messageSending || "Envoi en cours…",
        }
        : null;

    const afficherBandeau = (message, avecNouvelEssai) => {
        if (!offlineBanner || !offlineMessage) return;
        offlineMessage.textContent = message;
        offlineBanner.hidden = false;
        if (offlineRetry) offlineRetry.hidden = !avecNouvelEssai;
    };

    const masquerBandeau = () => {
        if (!offlineBanner) return;
        offlineBanner.hidden = true;
        if (offlineRetry) offlineRetry.hidden = true;
    };

    const majEtatReseau = () => {
        const enLigne = navigator.onLine;
        document.body.classList.toggle("is-offline", !enLigne);

        if (!enLigne) {
            afficherBandeau(messagesReseau ? messagesReseau.offline : "", derniereSoumission !== null);
        } else if (derniereSoumission !== null) {
            afficherBandeau(messagesReseau ? messagesReseau.online : "", true);
        } else {
            masquerBandeau();
        }
    };

    const restaurerApresEnvoi = (form, bouton, libelleInitial) => {
        delete form.dataset.envoiEnCours;
        form.removeAttribute("aria-busy");
        if (bouton) {
            bouton.disabled = false;
            bouton.removeAttribute("aria-busy");
            if (libelleInitial !== null) bouton.textContent = libelleInitial;
        }
    };

    const envoyerFormulaire = async (form, donnees) => {
        if (form.dataset.envoiEnCours === "1") return;

        const bouton = form.querySelector('button[type="submit"], input[type="submit"]');
        const libelleInitial = bouton ? bouton.textContent : null;
        form.dataset.envoiEnCours = "1";
        form.setAttribute("aria-busy", "true");
        if (bouton) {
            bouton.disabled = true;
            bouton.setAttribute("aria-busy", "true");
            bouton.textContent = messagesReseau ? messagesReseau.sending : "Envoi…";
        }

        try {
            const reponse = await fetch(form.action || window.location.href, {
                method: "POST",
                body: donnees,
                credentials: "same-origin",
                headers: { "X-Requested-With": "XMLHttpRequest" },
                redirect: "follow",
            });

            if (!reponse.ok) {
                throw new Error("Réponse HTTP " + reponse.status);
            }

            derniereSoumission = null;
            masquerBandeau();
            window.location.assign(reponse.url || "/dashboard");
        } catch (erreur) {
            derniereSoumission = { form, donnees };
            afficherBandeau(messagesReseau ? messagesReseau.failed : "", true);
            restaurerApresEnvoi(form, bouton, libelleInitial);
        }
    };

    document.addEventListener("submit", (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ((form.getAttribute("method") || "get").toLowerCase() !== "post") return;
        if (!form.hasAttribute("data-offline-form")) return;
        if (form.querySelector('input[type="file"]')) return;
        if (form.hasAttribute("data-stepper") && !form.checkValidity()) return;

        event.preventDefault();

        const donnees = new FormData(form);
        if (!navigator.onLine) {
            derniereSoumission = { form, donnees };
            afficherBandeau(messagesReseau ? messagesReseau.offline : "", true);
            return;
        }

        envoyerFormulaire(form, donnees);
    }, true);

    if (offlineRetry) {
        offlineRetry.addEventListener("click", () => {
            if (!derniereSoumission) return;
            if (!navigator.onLine) {
                afficherBandeau(messagesReseau ? messagesReseau.offline : "", true);
                return;
            }
            const { form, donnees } = derniereSoumission;
            envoyerFormulaire(form, donnees);
        });
    }

    window.addEventListener("offline", majEtatReseau);
    window.addEventListener("online", majEtatReseau);
    majEtatReseau();
})();
