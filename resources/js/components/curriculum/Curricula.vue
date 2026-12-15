<template>
    <div class="d-flex flex-column">
        <TabList
            class="px-3"
            model="curriculum"
            :tabs="[
                { icon: 'fa-heart', label: 'global.tag.favourite.plural', filter: 'favourite' },
                { icon: 'fa-th', label: ['global.all', 'global.curriculum.title'], filter: 'all' },
                { icon: 'fa-user', label: ['global.my', 'global.curriculum.title'], filter: 'owner', permission: 'curriculum_create' },
                { icon: 'fa-paper-plane', label: 'global.shared_by_me', filter: 'shared_by_me', permission: 'curriculum_create' },
                { icon: 'fa-share-nodes', label: 'global.shared_with_me', filter: 'shared_with_me' },
                { icon: 'fa-eye-slash', label: 'global.tag.hidden.singular', filter: 'hidden' },
                { icon: 'fa-user-tie', label: 'Admin', filter: 'admin', permission: 'is_admin' },
            ]"
            @change-tab="setFilter($event.filter)"
            :initial-tab="initialTab"
        />

        <div
            id="curriculum-content"
            class="px-3"
        >
            <IndexWidget v-if="checkPermission('curriculum_create')
                    && (filter === 'all' || filter  === 'owner' || filter === 'favourite')"
                         key="curriculumCreate"
                         modelName="Curriculum"
                         url="/curricula"
                         :create=true
                         :label="trans('global.curriculum.create')"
            />

            <IndexWidget v-for="(curriculum, index) in curricula"
                         :id="curriculum.id"
                         :key="'curriculumIndex' + curriculum.id"
                         :model="curriculum"
                         modelName="Curriculum"
                         url="/curricula"
                         :hidable="true"
                         @favour-status-changed="(newStatus) => newStatus === false && filter === 'favourite' && curricula.splice(index, 1)"
            >
                <template #icon>
                    <i v-if="curriculum.type_id === 1"
                       class="fa fa-globe"
                    ></i>
                    <i v-else-if="curriculum.type_id === 2"
                       class="fa fa-university"
                    ></i>
                    <i v-else-if="curriculum.type_id === 3"
                       class="fa fa-users"
                    ></i>
                    <i v-else-if="curriculum.owner_id != $userId"
                       class="fa fa-share-nodes"
                    ></i>
                    <i v-else
                       class="fa fa-user"
                    ></i>
                </template>

                <template v-if="isAdmin" #owner>
                    <div
                        class="owner-badge position-absolute bg-primary px-2"
                        style="top: 100px; left: -6px;"
                    >
                        {{ curriculum.owner.firstname }} {{ curriculum.owner.lastname }}
                    </div>
                </template>

                <template v-if="curriculum.archived" #badges>
                    <span
                        class="btn btn-info btn-xs position-absolute"
                        style="bottom: 5px; right: 5px;"
                    >
                        <i class="fa fa-box-archive"></i>
                        {{ trans('global.curriculum.fields.archived') }}
                    </span>
                </template>

                <template #dropdown>
                    <DropdownButton
                        :entries="[
                            { icon: 'fa-pencil-alt', label: 'global.curriculum.edit', callback: () => editCurriculum(curriculum), condition: ownerOrAdmin(curriculum), permission: 'curriculum_edit' },
                            { icon: 'fa-tag', label: 'global.tag.title', callback: () => manageTags(curriculum), permission: 'tag_access' },
                            { icon: 'fa-share-alt', label: 'global.curriculum.share', callback: () => shareCurriculum(curriculum), condition: ownerOrAdmin(curriculum) },
                            { icon: 'fa-copy', label: 'global.curriculum.copy', callback: () => confirmCurriculumCopy(curriculum), condition: curriculum.type_id === 1 && checkPermission('is_teacher') },
                            { slot: 'hide' },
                            { hr: true, condition: ownerOrAdmin(curriculum) },
                            { icon: 'fa-trash', label: 'global.curriculum.delete', callback: () => confirmItemDelete(curriculum), condition: ownerOrAdmin(curriculum), permission: 'curriculum_delete', class: 'text-danger' },
                        ]"
                        :color="curriculum.color"
                    >
                        <template #hide>
                            <Hide
                                url="/curricula/[id]/hide"
                                :model="curriculum"
                                :is-hidden="curriculum.is_hidden"
                                @mark-status-changed="curricula.splice(index, 1)"
                            />
                        </template>
                    </DropdownButton>
                </template>
            </IndexWidget>
        </div>

        <DataTable
            ref="datatable"
            id="curriculum-datatable"
            :columns="columns"
            :options="dtOptions('/curricula/list')"
            class="d-none"
            @xhr="xhrEvent"
        />

        <Teleport to="body">
            <TagComponentModal event-prefix="curriculum" model-namespace="\App\Curriculum"/>
            <CurriculumModal/>
            <SubscribeModal/>
            <MediumModal/>
            <ConfirmModal
                :showConfirm="showConfirm"
                :title="trans('global.curriculum.delete')"
                :description="trans('global.curriculum.delete_helper')"
                @close="showConfirm = false"
                @confirm="() => {
                    showConfirm = false;
                    destroy();
                }"
            />
            <ConfirmModal
                :showConfirm="showCopy"
                :title="trans('global.curriculum.copy')"
                css='primary'
                @close="showCopy = false"
                @confirm="() => {
                    showCopy = false;
                    copyCurriculum(this.currentCurriculum);
                }"
            >
                <template #body>
                    <div class="p-3">
                        <p>{{ trans('global.curriculum.copy_helper') }}</p>
                        <Switch
                            id="curriculum-copy-with-media"
                            :label="trans('global.curriculum.copy_with_media')"
                            v-model="copyWithmedia"
                            helper="global.curriculum.copy_media_note"
                        />
                    </div>
                </template>
            </ConfirmModal>
        </Teleport>
    </div>
</template>
<script>
import IndexWidget from "../uiElements/IndexWidget.vue";
import DropdownButton from "../uiElements/DropdownButton.vue";
import ConfirmModal from "../uiElements/ConfirmModal.vue";
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-bs5';
import MediumModal from "../media/MediumModal.vue";
import SubscribeModal from "../subscription/SubscribeModal.vue";
import CurriculumModal from "./CurriculumModal.vue";
import Favourite from "../tag/Favourite.vue";
import Hide from "../tag/Hide.vue";
import Switch from "../forms/Switch.vue";
import useTaggableDataTable from "../tag/useTaggableDataTable.js";
import TabList from "../uiElements/TabList.vue";
import TagComponentModal from "../tag/TagComponentModal.vue";

DataTable.use(DataTablesCore);

export default {
    components: {
        TagComponentModal,
        TabList,
        Hide,
        Switch,
        Favourite,
        IndexWidget,
        DropdownButton,
        MediumModal,
        DataTable,
        SubscribeModal,
        ConfirmModal,
        CurriculumModal,
    },
    setup() {
        const {selectedTags, selectedNegativeTags, dtOptions} = useTaggableDataTable();

        return {selectedTags, selectedNegativeTags, dtOptions}
    },
    data() {
        return {
            component_id: this.$.uid,
            initialTab: 0,
            curricula: [],
            subscriptions: {},
            showConfirm: false,
            showCopy: false,
            copyWithmedia: false,
            currentCurriculum: {},
            columns: [
                {title: 'id', data: 'id'},
                {title: 'title', data: 'title', searchable: true},
                {title: 'description', data: 'description', searchable: true},
            ],
            filter: 'favourite',
            dt: null,
        }
    },
    methods: {
        manageTags(curriculum) {
            this.globalStore.showModal('tag-component-modal', curriculum);
        },
        confirmItemDelete(curriculum) {
            this.currentCurriculum = curriculum;
            this.showConfirm = true;
        },
        editCurriculum(curriculum) {
            curriculum.tags = curriculum.tags.map(tag => tag.id ?? tag);
            this.globalStore.showModal('curriculum-modal', curriculum);
        },
        shareCurriculum(curriculum) {
            this.globalStore.showModal('subscribe-modal', {
                modelId: curriculum.id,
                modelUrl: 'curriculum',
                shareWithUsers: true,
                shareWithGroups: true,
                shareWithOrganizations: true,
                shareWithToken: true,
                canEditCheckbox: true,
            });
        },
        confirmCurriculumCopy(curriculum) {
            this.currentCurriculum = curriculum;
            this.copyWithmedia = false;
            this.showCopy = true;

            setTimeout(() => {
                this.enableTooltips();
            }, 100);
        },
        copyCurriculum(curriculum) {
            axios.post('/curricula/' + curriculum.id + '/copy', { copyWithMedia: this.copyWithmedia })
                .then(res => {
                    this.curricula.push(res.data);
                })
                .catch(e => {
                    this.toast.error(this.errorMessage(e));
                    console.log(e.response);
                });
        },
        setFilter(filter) {
            this.filter = filter;
            this.dt.ajax.url('/curricula/list?filter=' + this.filter).load();
        },
        xhrEvent(e, settings, json) {
            // if user doesn't have any favourited objects, default to 'all'-tab
            if (json.draw === 1 && json.data.length === 0) {
                this.initialTab = 1;
                this.setFilter('all');
                return;
            }
            this.curricula = json.data;
        },
        ownerOrAdmin(curriculum) {
            return curriculum.owner_id == this.$userId || this.isAdmin;
        },
        destroy() {
            axios.delete('/curricula/' + this.currentCurriculum.id)
                .then(res => {
                    let index = this.curricula.indexOf(this.currentCurriculum);
                    this.curricula.splice(index, 1);
                })
                .catch(e => {
                    this.toast.error(this.errorMessage(e));
                    console.log(e.response);
                });
        },
    },
    computed: {
        isAdmin() {
            return this.checkPermission('is_admin');
        },
    },
    mounted() {
        this.globalStore['showSearchbar'] = true;
        this.globalStore['searchTagModelContext'] = 'App\\Curriculum';

        this.dt = this.$refs.datatable.dt;

        this.$eventHub.on('curriculum-added', curriculum => {
            this.curricula.push(curriculum);
        });
        this.$eventHub.on('curriculum-imported', curricula => {
            this.globalStore.closeModal('curriculum-modal');
            this.loaderEvent(); //todo -> use global widget to get add working
        });

        this.$eventHub.on('curriculum-updated', updatedCurriculum => {
            let cur = this.curricula.find(c => c.id === updatedCurriculum.id);

            Object.assign(cur, updatedCurriculum);
        });

        this.$eventHub.on('filter', filter => {
            this.selectedTags = filter.tags;
            this.selectedNegativeTags = filter.negativeTags;

            this.dt.search(filter.searchString).draw();
        });
    },
}
</script>
<style>
.owner-badge {
    &::before {
        content: '';
        position: absolute;
        top: 100%;
        left: 0;
        border-top: 4px solid #1e40af;
        border-right: 3px solid #1e40af;
        border-bottom: 4px solid transparent;
        border-left: 3px solid transparent;
    }

    &::after {
        content: '';
        position: absolute;
        left: 100%;
        border: 0.75rem solid transparent;
        border-left-color: var(--bs-primary);
    }
}
</style>