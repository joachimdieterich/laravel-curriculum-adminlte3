<template>
    <Modal
        ref="modal"
        model="kanban"
        modalName="kanban-modal"
        :form="form"
        :require-title="true"
        :show-description-field="true"
        :show-owner-field="form.id && checkPermission('is_teacher')"
        :show-display-section="true"
        :show-medium-field="true"
        :show-permission-section="true"
        :intercept-save="true"
        @opened="preProcessing()"
        @save="postProcessing()"
    >
        <template #general-extended>
            <TagMultiselect
                class="mt-3"
                type="App\Kanban"
                :model-id="form.id"
                :selectedTags="form.tags"
                @selectedValue="data => form.tags = data"
                @cleared="form.tags = []"
                @tag-attached="tag => form.tags.push(tag)"
            />
        </template>
        <template #permissions>
            <Switch
                id="kanban-commentable"
                class="mb-2"
                label="global.commentable"
                v-model="form.commentable"
            />

            <Switch
                id="kanban-auto-refresh"
                class="mb-2"
                label="global.auto_refresh"
                v-model="form.auto_refresh"
            />

            <Switch
                id="kanban-only-edit-owned-items"
                class="mb-2"
                label="global.kanban.allow_edit_unowned_items"
                v-model="form.allow_edit_unowned_items"
            />

            <Switch
                id="kanban-collapse-items"
                class="mb-2"
                label="global.kanban.collapse_items"
                v-model="form.collapse_items"
            />

            <Switch
                id="kanban-allow-copy"
                label="global.kanban.allow_copy"
                v-model="form.allow_copy"
            />
        </template>
    </Modal>
</template>
<script>
import Modal from '../uiElements/Modal.vue';
import Form from 'form-backend-validation';
import TagMultiselect from "../tag/TagMultiselect.vue";
import Switch from '../forms/Switch.vue';

export default {
    name: 'kanban-modal',
    components: {
        Modal,
        Switch,
        TagMultiselect,
    },
    props: {
        params: {
            type: Object,
            default: null,
        },
    },
    data() {
        return {
            component_id: this.$.uid,
            form: new Form({
                id: null,
                title: '',
                description: '',
                owner_id: null,
                color:'#27AF60',
                medium_id: null,
                commentable: true,
                auto_refresh: false,
                allow_edit_unowned_items: true, // replaces 'only_edit_owned_items' to match shown translation
                only_edit_owned_items: false, // actual value that gets sent to backend
                collapse_items: false,
                allow_copy: true,
                tags: [],
            }),
        }
    },
    methods: {
        preProcessing() {
            this.form.allow_edit_unowned_items = !this.form.only_edit_owned_items;
        },
        postProcessing() {
            this.form.only_edit_owned_items = !this.form.allow_edit_unowned_items;

            if (this.form.id) this.$refs.modal.update();
            else this.$refs.modal.add();
        },
    },
}
</script>