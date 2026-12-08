<template>
    <span class="form-check form-switch">
        <input
            :id="id"
            class="form-check-input"
            type="checkbox"
            role="switch"
            :disabled="disabled"
            :checked="modelValue"
            @change="$emit('update:modelValue', $event.target.checked)"
            switch
        >
        <label
            class="form-check-label"
            :for="id"
        >
            {{ trans(label) }}
            <button v-if="helper"
                type="button"
                class="btn px-1 py-0 border-0 text-secondary shadow-none"
                style="transform: translateY(-0.1em);"
                data-bs-toggle="tooltip"
                :data-bs-title="trans(helper)"
            >
                <i class="fa fa-circle-question"></i>
            </button>
        </label>
    </span>
</template>
<script>
export default {
    name: "Switch",
    emits: ['update:modelValue'],
    props: {
        id: {
            type: String,
            required: true,
        },
        label: {
            type: String,
            required: true,
            description: 'translation-key to describe the switch'
        },
        disabled: {
            type: Boolean,
            default: false,
        },
        modelValue: {
            type: Boolean,
            default: false,
        },
        helper: {
            type: String,
            default: null,
            description: 'translation-key to add additional information about the switch'
        },
    },
}
</script>