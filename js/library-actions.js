/**
 * Provides asynchronous library actions for MyShelf.
 *
 * Handles Add to My Library forms without leaving the current page,
 * allowing search results to remain visible after a book is added.
 */

"use strict";

/*
 * Listen at the document level so this also works for forms that are
 * created later when Open Library search results are displayed.
 */
document.addEventListener("submit", function (event) {
    // find the form that was submitted
    const form = event.target;

    // Ignore form submissions that are not Add to My Library forms.
    if (
        !(form instanceof HTMLFormElement) ||
        !form.classList.contains("add-book-form")
    ) {
        return;
    }

    // Submit through JavaScript so the current search results stay visible.
    event.preventDefault();
    addBookToLibrary(form);
});

/**
 * Submits an Add to My Library form asynchronously.
 *
 * @param {HTMLFormElement} form
 */
async function addBookToLibrary(form) {

    // Search inside the specific form that was submitted for its submit button
    const button = form.querySelector('button[type="submit"]');

    if (!button) {
        return;
    }

    // Save the original label so it can be restored if the request fails.
    const originalText = button.textContent;
    const status = getAddBookStatus(form);

    // Prevent duplicate clicks and show that the request is in progress.
    button.disabled = true;
    button.textContent = "Adding...";
    status.textContent = "";


    try {
        const response = await fetch(
            form.action,
            {
                method: "POST",
                body: new FormData(form), // FormData collects all hidden book fields just like a normal form Post
                headers: {"Accept": "application/json"} // Tell PHP JavaScript expects a JSON response, not a redirect
            }
        );

        const data = await response.json();

        /*
         * A session may expire while the user is browsing.
         * In that case, send them back through the normal login page.
         */
        if (response.status === 401) {
            window.location.href = data.loginUrl;
            return;
        }

        // Treat either an HTTP failure or an application failure as an error.
        if (!response.ok || !data.success) {
            throw new Error(
                data.message ||
                "The book could not be added."
            );
        }

        if (data.alreadyExists) {
            button.textContent = "Already Added";
        } else {
            button.textContent = "Added";
        }

        button.classList.add("book-added");

    } catch (error) {
        console.error(
            "MyShelf add-book request failed:",
            error
        );

        // Restore the button so the user can retry after a failed request.
        button.disabled = false;
        button.textContent = originalText;

        status.textContent = "The book could not be added. Please try again.";
    }
}

/**
 * Finds or creates the status message associated with an add form.
 *
 * @param {HTMLFormElement} form
 * @returns {HTMLElement}
 */
function getAddBookStatus(form) {
    let status = form.querySelector(".add-book-status");

    if (status) {
        return status;
    }

    status = document.createElement("span");

    status.classList.add("add-book-status");

    status.setAttribute(
        "aria-live",
        "polite"
    );

    form.appendChild(status);

    return status;
}


// ============================================================
// Remove from Library
// ============================================================

/*
 * Ask for confirmation before allowing a Remove from Library
 * form to submit and permanently remove the user's library record.
 *
 * Ideally, should be updated with a custom confirmation dialogue,
 * though window.confirm() is more than functional for a prototype.
 */
document.addEventListener("submit", function (event) {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) ||
        !form.classList.contains("remove-book-form")) {

        return;
    }

    const title = form.dataset.title || "this book";

    const confirmed = window.confirm('Remove "' + title + '" from your library?');

    if (!confirmed) {
        event.preventDefault();
    }
});

// ============================================================
// Scrollable Library Notes
// ============================================================

/**
 * Enables keyboard focus only for notes that require scrolling.
 */
function updateScrollableNotes() {
    document.querySelectorAll(".library-notes p").forEach(note => {
        if (note.scrollHeight > note.clientHeight) {
            note.tabIndex = 0;
        } else {
            note.removeAttribute("tabindex");
        }
    });
}

updateScrollableNotes();

window.addEventListener("resize", updateScrollableNotes);