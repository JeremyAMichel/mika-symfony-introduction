import { Controller } from "@hotwired/stimulus";

/**
 * Contrôleur Stimulus pour le CRUD Ajax des tâches.
 *
 * Cibles déclarées :
 *   - modal          : la div overlay de la modale
 *   - modalTitle     : le <h2> dans la modale
 *   - form           : le <form> Symfony dans la modale
 *   - taskList       : le <tbody> du tableau
 *   - errorContainer : la zone d'affichage des erreurs API
 */
export default class extends Controller {
    static targets = [
        "modal",
        "modalTitle",
        "form",
        "taskList",
        "errorContainer",
    ];

    // ── Ouverture modale ────────────────────────────────────────────────

    openCreate(event) {
        event.preventDefault();
        this.#resetForm();
        this.formTarget.action = "/task/new";
        this.formTarget.dataset.editId = "";
        this.modalTitleTarget.textContent = "Nouvelle tâche";
        this.#openModal();
    }

    async openEdit(event) {
        const id = event.currentTarget.dataset.taskId;

        const response = await fetch(`/task/${id}`, {
            headers: { Accept: "application/json" },
        });

        if (!response.ok) {
            alert("Impossible de charger la tâche.");
            return;
        }

        const task = await response.json();

        this.#resetForm();
        // Pré-remplissage des champs du formulaire Symfony
        this.formTarget.elements["task[title]"].value = task.title ?? "";
        this.formTarget.elements["task[description]"].value =
            task.description ?? "";
        this.formTarget.elements["task[isDone]"].checked = task.isDone;

        // Passage en mode édition
        this.formTarget.action = `/task/${id}`;
        this.formTarget.dataset.editId = id;
        this.modalTitleTarget.textContent = "Modifier la tâche";
        this.#openModal();
    }

    closeModal() {
        this.modalTarget.classList.add("hidden");
        this.#hideErrors();
    }

    // ── Soumission du formulaire ────────────────────────────────────────

    async submitForm(event) {
        event.preventDefault();
        this.#hideErrors();

        const editId = this.formTarget.dataset.editId;
        const url = editId ? `/task/${editId}` : "/task/new";

        const response = await fetch(url, {
            method: "POST",
            body: new FormData(this.formTarget),
            headers: { Accept: "application/json" },
        });

        const data = response.status === 204 ? null : await response.json();

        if (response.ok) {
            editId ? this.#updateRow(data) : this.#addRow(data);
            this.closeModal();
        } else {
            this.#showErrors(data?.errors ?? {});
        }
    }

    // ── Suppression ─────────────────────────────────────────────────────

    async deleteTask(event) {
        if (!confirm("Confirmer la suppression de cette tâche ?")) return;

        const { taskId: id, csrfToken } = event.currentTarget.dataset;

        const response = await fetch(`/task/${id}`, {
            method: "DELETE",
            headers: {
                Accept: "application/json",
                "X-CSRF-Token": csrfToken,
            },
        });

        if (response.status === 204) {
            document.getElementById(`task-row-${id}`)?.remove();
            this.#showEmptyRowIfNeeded();
        } else {
            const data = await response.json();
            alert(data.error ?? "Erreur lors de la suppression.");
        }
    }

    // ── Helpers privés ──────────────────────────────────────────────────

    #openModal() {
        this.modalTarget.classList.remove("hidden");
    }

    #resetForm() {
        this.formTarget.reset();
        this.#hideErrors();
    }

    #showErrors(errors) {
        const messages = Object.values(errors).flat().join("<br>");
        this.errorContainerTarget.innerHTML = messages;
        this.errorContainerTarget.classList.remove("hidden");
    }

    #hideErrors() {
        this.errorContainerTarget.classList.add("hidden");
        this.errorContainerTarget.innerHTML = "";
    }

    #addRow(task) {
        document.getElementById("empty-row")?.remove();
        this.taskListTarget.insertAdjacentHTML(
            "beforeend",
            this.#buildRowHtml(task),
        );
    }

    #updateRow(task) {
        const existing = document.getElementById(`task-row-${task.id}`);
        if (existing) {
            existing.outerHTML = this.#buildRowHtml(task);
        }
    }

    #showEmptyRowIfNeeded() {
        if (this.taskListTarget.querySelectorAll("tr").length === 0) {
            this.taskListTarget.innerHTML = `
                <tr id="empty-row">
                    <td colspan="5" class="px-4 py-8 text-center text-gray-400">Aucune tâche pour le moment.</td>
                </tr>`;
        }
    }

    /**
     * Construit le HTML d'une ligne de tableau à partir des données JSON.
     * Le token CSRF de suppression est retourné par l'API et stocké en data-attribute
     * pour pouvoir supprimer la ligne sans rechargement.
     */
    #buildRowHtml(task) {
        return `
            <tr id="task-row-${task.id}" class="border-t hover:bg-gray-50">
                <td class="px-4 py-3 font-medium">${this.#escape(task.title)}</td>
                <td class="px-4 py-3 text-gray-500">${task.description ? this.#escape(task.description) : "—"}</td>
                <td class="px-4 py-3 text-center">${task.isDone ? "✅" : "⬜"}</td>
                <td class="px-4 py-3 text-gray-400">${task.createdAt}</td>
                <td class="px-4 py-3 flex gap-2 justify-end">
                    <button
                        class="bg-amber-400 hover:bg-amber-500 text-white text-xs px-3 py-1 rounded transition-colors"
                        data-action="click->task-crud#openEdit"
                        data-task-id="${task.id}"
                    >Éditer</button>
                    <button
                        class="bg-red-500 hover:bg-red-600 text-white text-xs px-3 py-1 rounded transition-colors"
                        data-action="click->task-crud#deleteTask"
                        data-task-id="${task.id}"
                        data-csrf-token="${task.csrfDeleteToken}"
                    >Supprimer</button>
                </td>
            </tr>`;
    }

    /** Échappe les caractères HTML pour éviter les injections XSS. */
    #escape(text) {
        const div = document.createElement("div");
        div.appendChild(document.createTextNode(String(text)));
        return div.innerHTML;
    }
}
