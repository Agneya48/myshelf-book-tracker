/**
 * Provides shared Open Library search functionality for MyShelf.
 *
 * Handles book searches, pagination, and reusable book-card creation
 * for pages that contain a MyShelf search interface.
 */

"use strict";


// ============================================================
// Search Initialization
// ============================================================

// Initialize every search form found on the current page
const searchForms = document.querySelectorAll(".book-search");

searchForms.forEach(initializeBookSearch);

/**
 * Initializes a MyShelf book-search form.
 *
 * @param {HTMLFormElement} form
 */
function initializeBookSearch(form) {
    const input = form.querySelector(".book-search-input");

    // Use the form's data attributes to find its result and pagination areas
    const results = document.getElementById(form.dataset.resultsId);
    const pagination = document.getElementById(form.dataset.paginationId);
    const heading = document.getElementById(form.dataset.headingId);
    const count = document.getElementById(form.dataset.countId);

    // Advanced search controls are optional because the homepage uses a simpler version of the search component.
    const isAdvanced = form.classList.contains("advanced-book-search");
    const titleInput = form.querySelector(".book-search-title");
    const authorInput = form.querySelector(".book-search-author");
    const subjectInput = form.querySelector(".book-search-subject");
    const isbnInput = form.querySelector(".book-search-isbn");
    const yearFrom = form.querySelector(".book-search-year-from");
    const yearTo = form.querySelector(".book-search-year-to");
    const sort = form.querySelector(".book-search-sort");
    const clearFilters = form.querySelector(".clear-search-filters");

    // Stop if the page is missing any required part of the search component
    if (!input || !results || !pagination) {
        return;
    }

    // Keep the search component's state and settings together so they can
    // be reused by searching, pagination, and book-card display functions.
    const state = {
        input: input,
        results: results,
        pagination: pagination,
        heading: heading,
        count: count,
        isAdvanced: isAdvanced,
        query: "",
        filters: {}, // stores submitted search criteria, can be none or several
        page: 1,
        limit: Number.parseInt(form.dataset.limit, 10) || 12, // Default pagination value: 12
        maxPages: Number.parseInt(form.dataset.maxPages, 10) || 25, // Default max pages: 25
        isLoggedIn: form.dataset.loggedIn === "true" // converts back to boolean; True if "true", False if not
    };

    // Display page-supplied featured books when available.
    const featuredBooks = loadFeaturedBooks(form.dataset.featuredId);

    if (featuredBooks.length > 0) {
        displayBooks(featuredBooks, state);
    }

    // Add listener for the Clear Filters button on an advanced form if the button exists
    if (clearFilters) {
        clearFilters.addEventListener("click", function () {

            for (const field of [titleInput, authorInput, subjectInput, isbnInput]) {
                if (field) {field.value = "";}
            }
            if (yearFrom) {yearFrom.value = "";}
            if (yearTo) {yearTo.value = "";}
            if (sort) {sort.value = "";}
        });
    }

    // Event listener for Search fields, works for both standard search and advanced search
    form.addEventListener("submit", function (event) {
        event.preventDefault();

        const query = input.value.trim();

        // Advanced search form fields, default to blank
        const filters = {
            title: titleInput?.value.trim() || "",
            author: authorInput?.value.trim() || "",
            subject: subjectInput?.value.trim() || "",
            isbn: isbnInput?.value.trim() || "",
            yearFrom: yearFrom?.value || "",
            yearTo: yearTo?.value || "",
            sort: sort?.value || ""
        };


        const hasAdvancedFilters = isAdvanced && (
            filters.title !== "" ||
            filters.author !== "" ||
            filters.subject !== "" ||
            filters.isbn !== "" ||
            filters.yearFrom !== "" ||
            filters.yearTo !== ""
        );

        if (query === "" && !hasAdvancedFilters) {
            if (isAdvanced) {
                showSearchMessage(results, "Enter at least one search term or year.");
                pagination.hidden = true;

                if (count) {
                    count.hidden = true;
                }
            }

            return;
        }


        // Make sure the year range is valid.
        if (filters.yearFrom && filters.yearTo &&
            Number(filters.yearFrom) > Number(filters.yearTo)) {

            showSearchMessage(results, "The starting year cannot be after the ending year.");

            pagination.hidden = true;

            if (count) {count.hidden = true;}

            return;
        }

        // Save the submitted criteria for pagination.
        state.query = query;
        state.filters = filters;
        state.page = 1;

        if (state.heading) {
            state.heading.textContent = "Search Results";
        }

        searchBooks(state);

    });

}


// ============================================================
// Featured Book Data
// ============================================================

/**
 * Loads featured-book data supplied by the current page.
 *
 * @param {string} dataId
 * @returns {Array}
 */
function loadFeaturedBooks(dataId) {
    if (!dataId) {
        return [];
    }

    const dataElement = document.getElementById(dataId);

    if (!dataElement) {
        return [];
    }

    try {
        const books = JSON.parse(dataElement.textContent);

        return Array.isArray(books) ? books : [];

    } catch (error) {
        console.error("Featured book data could not be loaded:", error);

        return [];
    }
}


// ============================================================
// Open Library Search
// ============================================================

/**
 * Searches Open Library using the current search state.
 *
 * @param {Object} state
 */
async function searchBooks(state) {
    showSearchMessage(state.results, "Searching..."); // loading message while API request occurs
    state.pagination.hidden = true; // hide pagination until search finishes

    const params = buildSearchParams(state);

    // Attempt network/API operation, display caught error if failed
    try {
        // turns URLSearchParams into a URL query string and awaits response
        const response = await fetch(
            "https://openlibrary.org/search.json?" +
            params.toString()
        );

        // HTTP failure check; needed because fetch() does not treat HTTP error responses as exceptions automatically.
        if (!response.ok) {
            throw new Error("Open Library returned status " + response.status);
        }
        //convert response to json object
        const data = await response.json();

        // If data.docs is an array, use it. Otherwise, use an empty array.
        const books = Array.isArray(data.docs) ? data.docs : [];

        // Read Open Library's total result count, falling back to zero if absent.
        const totalResults = Number(
            data.numFound ||
            data.num_found ||
            0
        );

        updateSearchResultCount(state, totalResults);

        displayBooks(books, state);

        displayPagination(state, totalResults);

        // Scroll to the results once the book cards have been rendered.
        if (state.isAdvanced && state.heading) {
            requestAnimationFrame(() => {
                state.heading.scrollIntoView({behavior: "smooth", block: "start"});
            });
        }

    } catch (error) {
        console.error("Open Library search failed:", error);

        showSearchMessage(state.results, "Books could not be loaded. Please try again.");
    }
}

/**
 * Builds the Open Library API search parameters from the current search settings
 *
 * @param {Object} state - Current search component state and settings.
 * @returns URLSearchParams
 */
function buildSearchParams(state) {
    const params = new URLSearchParams({
        fields: "key,title,author_name,cover_i,first_publish_year",
        page: String(state.page),
        limit: String(state.limit),
        lang: "en"
    });

    // Preserve the homepage's original title-or-author search.
    if (!state.isAdvanced) {
        const query = escapeSearchQuery(state.query);

        params.set(
            "q",
            `title:"${query}" OR author:"${query}"`
        );

        return params;
    }

    // Advanced search: general keywords.
    if (state.query !== "") {
        params.set("q", state.query);
    }

    // Advanced search: individual metadata fields.
    const filters = state.filters;

    for (const field of ["title", "author", "subject", "isbn"]) {
        if (filters[field] !== "") {
            params.set(field, filters[field]);
        }
    }

    // Publication-year ranges require Open Library query syntax.
    if (filters.yearFrom || filters.yearTo) {
        const from = filters.yearFrom || "*";
        const to = filters.yearTo || "*";

        const yearRange = `first_publish_year:[${from} TO ${to}]`;
        const keywords = params.get("q");

        params.set(
            "q",
            keywords ? `${keywords} ${yearRange}` : yearRange
        );
    }

    if (filters.sort !== "") {
        params.set("sort", filters.sort);
    }

    return params;
}



/**
 * Displays the total number of results returned by the search.
 *
 * Now with fancy customization based on chosen advanced search criteria
 *
 * @param {Object} state
 * @param {number} totalResults
 */

function updateSearchResultCount(state, totalResults) {
    if (!state.count) {
        return;
    }

    const resultWord = totalResults === 1 ? "result" : "results";
    const criteria = [];

    if (state.query !== "") {
        criteria.push('Keywords: "' + state.query + '"');
    }

    if (state.isAdvanced) {
        const fields = {
            title: "Title",
            author: "Author",
            subject: "Subject",
            isbn: "ISBN"
        };

        for (const [field, label] of Object.entries(fields)) {
            const value = state.filters[field];

            if (value) {criteria.push(label + ': "' + value + '"');}
        }

        const yearFrom = state.filters.yearFrom;
        const yearTo = state.filters.yearTo;

        if (yearFrom || yearTo) {
            criteria.push("Years: " + (yearFrom || "*") + "–" + (yearTo || "*"));
        }
    }

    // If multiple criteria, join with a comma and space, otherwise leave blank
    const searchDescription = criteria.length > 0 ? " for " + criteria.join(", ") : "";

    state.count.textContent =
        totalResults.toLocaleString() + " " +
        resultWord + searchDescription;

    state.count.hidden = false;
}



// ============================================================
// Book Display
// ============================================================

/**
 * Displays a collection of books in the supplied container.
 *
 * @param {Array} books
 * @param {Object} state - Current search component state and settings
 */
function displayBooks(books, state) {
    state.results.replaceChildren(); // clear everything in results container

    if (books.length === 0) {
        showSearchMessage(state.results, "No books were found.");
        return;
    }

    books.forEach(function (book) {
        state.results.appendChild(createBookCard(book, state.isLoggedIn));
    });
}

/**
 * Creates a reusable book card from Open Library data.
 *
 * @param {Object} book
 * @param {boolean} isLoggedIn
 * @returns {HTMLElement}
 */
function createBookCard(book, isLoggedIn) {
    const card = document.createElement("article");
    card.classList.add("book-card");

    // Normalize Open library Key, see helper function normalizeWorkKey()
    const workKey = normalizeWorkKey(book.key);

    // If book.title has a value use it, otherwise use "Untitled"
    const titleText = book.title || "Untitled";

    let authorText = "Unknown author"; // author fallback

    // If author or authors exist, use them. Multiple authors may be offered and joined via commas
    if (Array.isArray(book.author_name) &&
        book.author_name.length > 0) {
        authorText = book.author_name.join(", ");
    }

    // Add the cover to the card
    card.appendChild(createBookCover(book, titleText));

    // Create title for displayed book card.
    // Use textContent so API-provided text is never interpreted as HTML
    const title = document.createElement("h3");
    title.textContent = titleText;
    card.appendChild(title);

    // Create author for displayed book card
    const author = document.createElement("p");
    author.textContent = authorText;
    card.appendChild(author);

    // And show the first published year on the card, but only if it exists
    if (book.first_publish_year) {
        const year = document.createElement("p");
        year.classList.add("book-year");

        year.textContent =
            "First published " +
            book.first_publish_year;

        card.appendChild(year);
    }

    // Only create a link if the book actually has a usable work key
    if (workKey !== "") {
        const viewLink = document.createElement("a");

        viewLink.classList.add("book-view-link");

        viewLink.href = "https://openlibrary.org" + workKey;

        // Open the external Open Library work page in a separate tab.
        viewLink.target = "_blank";
        viewLink.rel = "noopener noreferrer";

        viewLink.textContent = "View on Open Library";

        card.appendChild(viewLink);

        card.appendChild(
            createAddBookForm(
                book,
                workKey,
                titleText,
                authorText,
                isLoggedIn
            )
        );
    }

    return card;
}


// ============================================================
// Add to Library Forms
// ============================================================

/**
 * Creates the form used to add a search result to the user's library ("Add to My Library" or similar)
 *
 * @param {Object} book
 * @param {string} workKey
 * @param {string} title
 * @param {string} author
 * @param {boolean} isLoggedIn
 * @returns {HTMLFormElement}
 */
function createAddBookForm(
    book,
    workKey,
    title,
    author,
    isLoggedIn
) {
    const form = document.createElement("form");

    // library-actions.js uses this class to recognize Add to Library forms.
    form.classList.add("add-book-form");
    form.action = "actions/add-book.php";
    form.method = "post";

    // Submit the book metadata PHP needs to create the library record.
    form.appendChild(createHiddenInput("open_library_key", workKey));

    form.appendChild(createHiddenInput("title", title));

    form.appendChild(createHiddenInput("author", author));

    // Default to blank if no cover_id is available
    form.appendChild(
        createHiddenInput("cover_id", book.cover_i ? String(book.cover_i) : "")
    );

    // Default to blank if first_publish_year is unavailable
    form.appendChild(
        createHiddenInput("first_publish_year",
            book.first_publish_year ? String(book.first_publish_year) : ""
        )
    );

    const button = document.createElement("button");

    // Button text and function will change depending on login status
    if (isLoggedIn) {
        button.type = "submit";
        button.textContent = "Add to My Library";
    } else {
        button.type = "button";
        button.textContent = "Log In to Add";

        button.addEventListener("click", function () {
            window.location.href = "login.php";
        });
    }

    form.appendChild(button);
    return form;
}

/**
 * Creates a hidden form field used to submit book metadata.
 *
 * @param {string} name
 * @param {string} value
 * @returns {HTMLInputElement}
 */
function createHiddenInput(name, value) {
    const input = document.createElement("input");

    input.type = "hidden";
    input.name = name;
    input.value = value;

    return input;
}


// ============================================================
// Book Covers
// ============================================================

/**
 * Creates a cover image or fallback placeholder.
 *
 * @param {Object} book
 * @param {string} title
 * @returns {HTMLElement}
 */
function createBookCover(book, title) {
    // fallback if Open Library does not return a cover ID
    if (!book.cover_i) {
        return createCoverPlaceholder();
    }

    // Otherwise, create the appropriate image element
    const image = document.createElement("img");
    image.classList.add("book-cover");

    // Open Library's cover API. Returns a medium-sized cover.
    image.src =
        "https://covers.openlibrary.org/b/id/" +
        book.cover_i +
        "-M.jpg?default=false";

    image.alt = "Cover of " + title; // alternate text

    image.loading = "lazy"; // lazy loading so browser doesn't try to load every cover image at once

    // Replace missing or failed cover images with the normal placeholder.
    image.addEventListener(
        "error",
        function () {
            image.replaceWith(createCoverPlaceholder());
        }
    );

    return image;
}

/**
 * Creates the fallback shown when no cover is available.
 *
 * @returns {HTMLElement}
 */
function createCoverPlaceholder() {
    const placeholder = document.createElement("div");

    placeholder.classList.add("cover-placeholder");

    placeholder.textContent = "Book Cover";

    return placeholder;
}


// ============================================================
// Pagination
// ============================================================

/**
 * Creates Previous and Next pagination controls.
 *
 * @param {Object} state
 * @param {number} totalResults
 */
function displayPagination(state, totalResults) {
    // Remove old pagination controls
    state.pagination.replaceChildren();

    // Do nothing and hide pagination if there are no results
    if (totalResults === 0) {
        state.pagination.hidden = true;
        return;
    }

    // Round upward because the final page may contain fewer than 12 books
    const availablePages = Math.max(
        1,
        Math.ceil(totalResults / state.limit));

    /*
     * Do not offer thousands of pages for very large searches.
     * The user can refine the search after reaching the practical limit.
     */
    const totalPages = Math.min(
        availablePages,
        state.maxPages
    );

    const isCapped = availablePages > state.maxPages;

    const previousButton = document.createElement("button");
    previousButton.type = "button";
    previousButton.textContent = "Previous";
    previousButton.disabled = state.page <= 1; // page 1 has no Previous

    // Previous button event listener.
    previousButton.addEventListener("click", function () {
            if (state.page <= 1) {return;}
            state.page--;
            searchBooks(state);
        }
    );

    // Page status. Simply generates "Page 3 of 48", or something similar
    const pageStatus = document.createElement("span");
    pageStatus.classList.add("search-page-status");

    pageStatus.textContent =
        "Page " +
        state.page +
        " of " +
        totalPages +
        (isCapped ? "+" : "");

    // Next Button
    const nextButton = document.createElement("button");
    nextButton.type = "button";
    nextButton.textContent = "Next";

    nextButton.disabled = state.page >= totalPages;

    nextButton.addEventListener("click", function () {
            if (state.page >= totalPages) {
                return;
            }
            state.page++;
            searchBooks(state);
        }
    );

    // Actually add the controls and set it to be displayed
    state.pagination.appendChild(previousButton);
    state.pagination.appendChild(pageStatus);
    state.pagination.appendChild(nextButton);

    state.pagination.hidden = false;
}


// ============================================================
// Utility Helpers
// ============================================================

/**
 * Escapes characters that could interfere with the quoted search.
 *
 * @param {string} query
 * @returns {string}
 */
function escapeSearchQuery(query) {
    return query
        .replace(/\\/g, "\\\\")
        .replace(/"/g, '\\"');
}

/**
 * Normalizes an Open Library work key.
 *
 * @param {string} key
 * @returns {string}
 */
function normalizeWorkKey(key) {
    // Ensures all work keys are in the format of /works/OL893414W, or similar
    if (!key) {
        return "";
    }

    if (key.startsWith("/works/")) {
        return key;
    }

    return "/works/" + key;
}

/**
 * Replaces the results area with a status message, such as Searching...
 *
 * @param {HTMLElement} results
 * @param {string} message
 */
function showSearchMessage(results, message) {
    const paragraph = document.createElement("p");

    paragraph.classList.add("search-message");

    paragraph.textContent = message;

    results.replaceChildren(paragraph);
}
