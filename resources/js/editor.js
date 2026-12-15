const editor = document.querySelector('#editor')
if (editor) {
    const template = editor.querySelector('textarea')
    const menu = editor.querySelector('select')
    const systemKeys = [...menu.options].map(option => option.value)
    const keys = () => [...document.querySelectorAll('[data-field="key"]')]

    document.addEventListener('change', event => {
        if (!event.target.matches('[data-field="label"]')) return
        const key = event.target.closest('fieldset').querySelector('[data-field="key"]')
        if (key.value || !event.target.value.trim()) return
        const taken = new Set(['general_attachment', ...systemKeys, ...keys().map(input => input.value)])
        let base = event.target.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '')
        if (!/^[a-z]/.test(base)) base = 'isian_' + base
        base = base.slice(0, 46)
        let suggestion = base
        for (let i = 2; taken.has(suggestion); i++) suggestion = base + '_' + i
        key.value = suggestion
        key.dispatchEvent(new Event('input', { bubbles: true }))
    })

    function refreshOptions() {
        const options = keys().filter(input => /^[a-z][a-z0-9_]*$/.test(input.value))
            .map(input => new Option(input.value, input.value))
        document.querySelector('#dynamic-options').replaceChildren(...options)
    }
    menu.onfocus = refreshOptions
    menu.onpointerdown = refreshOptions

    function insert(text) {
        template.setRangeText(text, template.selectionStart, template.selectionEnd, 'end')
        template.focus()
    }
    menu.onchange = () => {
        if (menu.value) insert('{{' + menu.value + '}}')
        menu.value = ''
    }
    for (const button of editor.querySelectorAll('[data-format]')) {
        button.onclick = () => {
            const tag = button.dataset.format
            const selected = template.value.slice(template.selectionStart, template.selectionEnd)
            insert('[' + tag + ']' + selected + '[/' + tag + ']')
            if (!selected) template.selectionEnd = template.selectionStart - tag.length - 3
        }
    }
}
