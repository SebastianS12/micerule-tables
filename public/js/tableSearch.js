document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.table-search').forEach((search) => {
        const table = document.querySelector('table.' + CSS.escape(search.dataset.table));
        if(table) initTableSearch(search, table);
    });
});

function initTableSearch(search, table){
    const input = search.querySelector('.table-search-input');
    const clearButton = search.querySelector('.table-search-clear');
    const emptyMessage = search.querySelector('.table-search-empty');
    const status = search.querySelector('.table-search-status');

    //innerText: hidden content can't be found
    const rows = [...table.tBodies].flatMap((body) => [...body.rows]).map((row) => {
        const cells = [...row.cells].map((cell) => normalizeText(cell.innerText));
        return {
            element: row,
            text: cells.join('\n'),
            compactText: cells.map(removeSeparators).join('\n'),
        };
    });

    const update = () => {
        const terms = normalizeText(input.value).split(/\s+/).filter((term) => removeSeparators(term) !== '');
        if(terms.length > 0) lockColumnWidths(table);
        else unlockColumnWidths(table);

        let count = 0;
        rows.forEach((row) => {
            const isMatch = terms.every((term) => matchesTerm(row, term));
            row.element.hidden = !isMatch;
            if(isMatch) count++;
        });

        table.hidden = count === 0;
        emptyMessage.hidden = count !== 0;
        clearButton.hidden = input.value === '';
        status.textContent = terms.length === 0 ? '' : count + ' of ' + rows.length;
    };

    const clear = () => {
        input.value = '';
        update();
        input.focus();
    };

    input.addEventListener('input', update);
    input.addEventListener('keydown', (event) => {
        if(event.key === 'Escape' && input.value !== ''){
            event.preventDefault();
            clear();
        }
    });
    clearButton.addEventListener('click', clear);

    search.hidden = false;
    update(); //the browser keeps the text when going back to the page
}

//The columns would change their width with every letter
function lockColumnWidths(table){
    if(table.style.tableLayout === 'fixed' || !table.tHead || table.offsetWidth === 0) return;

    const headerCells = [...table.tHead.rows[0].cells];
    const widths = headerCells.map((cell) => cell.offsetWidth);
    const totalWidth = widths.reduce((sum, width) => sum + width, 0);
    if(totalWidth === 0) return; //no columns on narrow screens

    headerCells.forEach((cell, index) => cell.style.width = (100 * widths[index] / totalWidth) + '%');
    table.style.tableLayout = 'fixed';
}

function unlockColumnWidths(table){
    if(table.style.tableLayout !== 'fixed') return;

    [...table.tHead.rows[0].cells].forEach((cell) => cell.style.width = '');
    table.style.tableLayout = '';
}

//Postcodes and phone numbers are found with or without space or dash. Only terms with digits, "hall" shouldn't find "Marsh Alley"
function matchesTerm(row, term){
    return row.text.includes(term) || (/\d/.test(term) && row.compactText.includes(removeSeparators(term)));
}

//Lower case, without accents
function normalizeText(text){
    return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

function removeSeparators(text){
    return text.replace(/[^\p{L}\p{N}]/gu, '');
}
