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
