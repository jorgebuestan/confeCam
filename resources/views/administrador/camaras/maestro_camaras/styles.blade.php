<style>
    .rowborder {
        margin: 20px;
        /* Establece el margen deseado */
        padding: 10px;
        /* Añade un relleno interno para separar el contenido del margen */
        border: 2px solid #ccc;
        /* Añade un borde para crear el efecto rectangular */
        border-radius: 10px;
        /* Agrega bordes circulares en las esquinas */
        box-sizing: border-box;
        /* Incluye el borde y el relleno en el tamaño total del elemento */
    }

    /* Contenedor de elementos seleccionados */
    .container-selected-items {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5em;
        max-width: 100%;
        max-height: 90px;
        overflow-x: hidden;
        align-items: flex-start;
    }

    .selected-items {
        width: 100%;
        padding: 0.75rem;
        border: 1px dashed #d0d7e2;
        border-radius: 0.75rem;
        background: #f8fafc;
    }

    .selected-items strong {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #0f172a;
    }

    .selected-item {
        display: inline-block;
        word-wrap: break-word;
        word-break: break-word;
        white-space: normal;
        max-width: 100%;
        /* Adjust if container size is fixed */
        overflow-wrap: break-word;
        padding: 0.5em;
        background-color: #f9f9f9;
        border: 1px solid #ccc;
        color: white;
        border-radius: 0.25em;
        box-sizing: border-box;
    }

    .selected-items .badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.85rem;
        margin: 0.25rem 0.35rem 0 0;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        background-color: #0d6efd;
        color: #fff;
        border-radius: 9999px;
        box-shadow: 0 6px 12px rgba(13, 110, 253, 0.18);
    }

    .selected-items .badge .remove-item {
        margin-left: 0;
        display: inline-flex;
        color: inherit;
        font-weight: 700;
        cursor: pointer;
        transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .selected-items .badge .remove-item:hover {
        opacity: 0.75;
        transform: scale(1.1);
    }

    input:where(:not([type])):focus,
    [multiple]:focus,
    [type='search']:focus,
    select:focus {
        outline: 2px solid transparent;
        outline-offset: 2px;
        --tw-ring-inset: var(--tw-empty,
                /*!*/
                /*!*/
            );
        --tw-ring-offset-width: 0px;
        --tw-ring-offset-color: #fff;
        /* --tw-ring-color: #2563eb; */
        --tw-ring-offset-shadow: var(--tw-ring-inset) 0 0 0 var(--tw-ring-offset-width) transparent !important;
        --tw-ring-shadow: var(--tw-ring-inset) 0 0 0 calc(1px + var(--tw-ring-offset-width)) transparent !important;
        /* box-shadow: var(--tw-ring-offset-shadow), var(--tw-ring-shadow), var(--tw-shadow); */
        border-color: transparent !important;
    }

    .ms {
        position: relative;
        font: inherit;
        width: 100%;
    }

    .ms-control {
        display: flex;
        align-items: center;
        width: 100%;
        min-height: 3rem;
        padding: 0.4rem 0.65rem;
        border: 1px solid #d1d5db;
        border-radius: 0.65rem;
        background-color: #fff;
        cursor: text;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .ms-control:focus-within {
        border-color: #0d6efd;
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
    }

    .ms-input {
        flex: 1;
        border: 0;
        outline: 0;
        background: transparent;
        font-size: 0.95rem;
        color: #0f172a;
    }

    .ms-dropdown {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 0.75rem;
        background: #fff;
        box-shadow: 0 18px 32px rgba(15, 23, 42, 0.12);
        max-height: 280px;
        overflow: auto;
        display: none;
        z-index: 6000;
    }

    .ms-dropdown.show {
        display: block;
    }

    .ms-option {
        display: flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.55rem 0.85rem;
        cursor: pointer;
        font-size: 0.9rem;
        color: #1f2937;
        border-bottom: 1px solid rgba(226, 232, 240, 0.6);
    }

    .ms-option:last-child {
        border-bottom: 0;
    }

    .ms-option:hover {
        background: rgba(13, 110, 253, 0.08);
    }

    .ms-option.checked {
        background: rgba(13, 110, 253, 0.12);
        color: #0d6efd;
        font-weight: 600;
    }

    .ms-option.checked::before {
        content: "✔";
        font-size: 0.75rem;
        color: #0d6efd;
    }

    .ms-option.ms-empty {
        justify-content: center;
        font-style: italic;
        color: #94a3b8;
        cursor: default;
    }

    .swal2-container {
        z-index: 2000 !important;
    }
    
</style>
