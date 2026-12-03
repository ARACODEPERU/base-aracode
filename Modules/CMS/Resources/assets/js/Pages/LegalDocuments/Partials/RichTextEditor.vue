<script setup>
import Editor from '@tinymce/tinymce-vue';

/**
 * Editor enriquecido reutilizable para los bloques de contenido legal.
 * Se monta solo cuando la sección está abierta, para no cargar un TinyMCE
 * por cada cláusula del documento al mismo tiempo.
 */
const props = defineProps({
    modelValue: {
        type: String,
        default: '',
    },
    apiKey: {
        type: String,
        default: null,
    },
    height: {
        type: Number,
        default: 220,
    },
});

const emit = defineEmits(['update:modelValue']);

const init = {
    height: props.height,
    menubar: false,
    branding: false,
    language: 'es',
    plugins: 'anchor autolink charmap link lists searchreplace table visualblocks wordcount',
    toolbar: 'undo redo | blocks | bold italic underline | bullist numlist | link table | removeformat',
    content_style: 'body { font-family: Helvetica, Arial, sans-serif; font-size: 14px; }',
};
</script>

<template>
    <div class="overflow-hidden rounded-lg border border-gray-300 dark:border-gray-600">
        <Editor
            :api-key="apiKey"
            :model-value="modelValue"
            :init="init"
            @update:model-value="emit('update:modelValue', $event || '')"
        />
    </div>
</template>
