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
        font-size: 12px;
        padding: 8px 15px;
        margin: 5px 5px 0 0;
        display: inline-block;
        background-color: #007bff;
        color: #fff;
        border-radius: 3px;
    }

    .selected-items .badge .remove-item {
        margin-left: 5px;
        display: inline;
        color: #fff;
        font-weight: bold;
        cursor: pointer;
    }

    .selected-items .badge .remove-item:hover {
        color: #ff0000;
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

    .swal2-container {
        z-index: 2000 !important;
    }
    
</style>
