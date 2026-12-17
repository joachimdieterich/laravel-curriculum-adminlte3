<template>
    <Modal
        model="medium"
        modalName="medium-modal"
        :z-index="2000"
        :title="'global.medium.add'"
        :show-footer="tab !== 'external'"
        @save="add()"
    >
        <template #modal-body>
            <div class="modal-body d-md-flex">
                <!-- left side of menu (only visible to admins) -->
                <div v-if="isAdmin"
                    style="border-right: 1px solid lightgrey"
                >
                    <ul class="nav flex-column">
                        <li class="nav-link text-sm">
                            <a
                                href="#upload"
                                class="link-muted"
                                data-bs-toggle="tab"
                                @click="setTab('upload');"
                            >
                                {{ trans('global.medium.upload') }}
                            </a>
                        </li>
                        <li class="nav-link text-sm">
                            <a
                                href="#local-media"
                                class="link-muted"
                                data-bs-toggle="tab"
                                @click="setTab('media');"
                            >
                                {{ trans('global.medium.title') }}
                            </a>
                        </li>
                        <li
                            v-permission="'external_medium_create'"
                            class="nav-link text-sm"
                        >
                            <a
                                href="#external"
                                class="link-muted active show"
                                data-bs-toggle="tab"
                                @click="setTab('external')"
                            >
                                {{ trans('global.externalRepositorySubscription.title_singular') }}
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="p-1 flex-fill">
                    <div class="tab-content">
                        <div v-if="isAdmin"
                            id="upload"
                            class="tab-pane"
                        >
                            <form v-if="isInitial || isSaving"
                                action="javascript:void(0)"
                                enctype="multipart/form-data"
                                method="post"
                                @submit.prevent="uploadSubmit"
                            >
                                <div v-if="message != ''"
                                    class="alert alert-success"
                                >
                                    {{ message }}
                                </div>
                                <div class="dropbox text-secondary p-1 m-1">
                                    <input
                                        id="file"
                                        name="file"
                                        type="file"
                                        class="input-file"
                                        multiple
                                        :disabled="isSaving"
                                        :accept="accept"
                                        ref="file"
                                        @change="filesChange($event.target.name, $event.target.files); fileCount = $event.target.files.length"
                                        required
                                    />
                                    <p v-if="isInitial">
                                        <i class="fa fa-upload"></i><br>
                                        <span v-html="trans('global.medium.upload_helper')"></span>
                                    </p>
                                    <p v-if="isSaving">
                                        {{ fileCount }} {{ trans('global.medium.upload') }}...
                                    </p>
                                </div>
                            </form>

                            <div v-if="progressBar"
                                class="progress"
                            >
                                <div
                                    class="progress-bar" role="progressbar"
                                    :style="{width: progressBar + '%'}"
                                    :aria-valuenow="progressBar"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                ></div>
                            </div>
                        </div>

                        <div v-if="isAdmin"
                            id="local-media"
                            class="tab-pane m-2"
                        >
                            <div
                                id="media_create_datatable_filter"
                                class="dataTables_filter"
                            >
                                <input
                                    id="media_search_datatable"
                                    name="media_search_datatable"
                                    type="search"
                                    class="form-control form-control-sm"
                                    v-model="search"
                                    placeholder="Suchbegriff"
                                    aria-controls="media_create_datatable"
                                />
                            </div>
                            <div style="width: 600px;">
                                <div
                                    id="media-datatable-wrapper"
                                    class="w-100 dataTablesWrapper"
                                >
                                    <DataTable
                                        ref="datatable"
                                        id="media-datatable"
                                        :columns="columns"
                                        :options="$dtOptions"
                                        ajax="/media/list"
                                    />
                                </div>
                            </div>
                        </div>

                        <div
                            id="external"
                            class="position-relative tab-pane active show"
                        >
                            <RepositoryPluginCreate :model="form"/>
                            <div v-if="postProcess"
                                :id="'loading_' + component_id"
                                class="overlay d-flex align-items-center justify-content-center w-100 h-100"
                            >
                                <i class="fa fa-spinner fa-pulse fa-fw"></i>
                                <span>Fertigstellen...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </Modal>
</template>
<script>
import Modal from '../uiElements/Modal.vue';
import Form from 'form-backend-validation';
import DataTable from 'datatables.net-vue3';
import DataTablesCore from 'datatables.net-bs5';
import 'datatables.net-select-bs5';
import RepositoryPluginCreate from '../../../../app/Plugins/Repositories/edusharing/resources/js/components/Create.vue';

DataTable.use(DataTablesCore);

const STATUS_INITIAL = 0, STATUS_SAVING = 1, STATUS_SUCCESS = 2, STATUS_FAILED = 3;

export default {
    name: 'medium-modal',
    components: {
        Modal,
        RepositoryPluginCreate,
        DataTable,
    },
    data() {
        return {
            component_id: this.$.uid,
            tab: 'external',
            progressBar: false,
            subscribable_type: null,
            subscribable_id: null,
            form: new Form({
                path: '',
                thumb_path: '',
                medium_name: '',
                title: '',
                author: '',
                size: '',
                mimetype: '',
                license_id: '',
                external_id: '',
                subscribable_type: null,
                subscribable_id: null,
                repository: 'local',
                public: 0,
            }),
            currentStatus: STATUS_INITIAL,
            subscribeSelected: false,
            accept: '',
            callback: 'medium-added',
            callbackId: null,
            dt: null,
            search: '',
            searchTimeoutId: null,
            message: '',
            columns: [
                {
                    title: 'img',
                    data: 'id',
                    render: function(data, type, full, meta) {
                        return '<img src="/media/' + data + '" width="60"/>';
                    },
                },
                { title: 'title', data: 'title', searchable: true },
                { title: 'size', data: 'size' },
                { title: 'created_at', data: 'created_at' },
            ],
            postProcess: false,
        }
    },
    methods: {
        filesChange(fieldName, fileList) {
            const formData = new FormData();

            if (!fileList.length) return;
            Array.from(fileList).map(file => {
                formData.append(fieldName, file, file.name); // append the files to FormData
            });
            this.uploadSubmit(formData);
        },
        uploadSubmit(formData) {
            this.currentStatus = STATUS_SAVING;
            this.message = '';
            formData.append('path', this.form.path);
            formData.append('subscribable_type', this.form.subscribable_type);
            formData.append('subscribable_id', this.form.subscribable_id);
            formData.append('repository', this.form.repository);
            formData.append('public', this.form.public ?? 1);

            axios.post('/media', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                },
                onUploadProgress: function( progressEvent ) {
                    this.progressBar = parseInt(Math.round((progressEvent.loaded * 100) / progressEvent.total))
                }.bind(this)
            })
                .then((response) => {
                    this.globalStore.setSelectedMedia(response.data);
                    this.message = 'OK';
                    this.form.reset();
                    this.progressBar = false;
                });
        },
        subscribe() {
            this.globalStore.selectedMedia.forEach((medium) => {
                axios.post('/mediumSubscriptions', {
                    subscribable_type: this.subscribable_type,
                    subscribable_id: this.subscribable_id,
                    medium_id: medium.id
                }).then((response) => {
                    Object.assign(medium, response.data);
                });
            });
        },
        add() {
            // creating additional subscription is only neccessary for local media
            if (this.subscribeSelected && !this.postProcess) this.subscribe();

            this.$eventHub.emit(
                this.callback, //default callback == 'medium-added'
                {
                    id: this.callbackId,
                    selectedMedia:  this.globalStore.selectedMedia,
                    //'selectedMediumId':  this.globalStore.selectedMedia,
                    //'files': this.globalStore.selectedMedia,
                }
            );
            this.reset();
            this.globalStore.closeModal(this.$options.name);
        },
        reset() {
            this.globalStore.resetSelectedMedia();
            this.form.reset();

            this.currentStatus = STATUS_INITIAL;
            this.accept = '';
            this.callback = 'medium-added'; //previous eventHubCallbackFunction
            this.callbackId =  null; //previous eventHubCallbackParams
            this.public = 0;
            this.repository = 'local';
            this.subscribeSelected = false;
            this.message = '';
            this.progressBar = false;
        },
        setTab(tab) {
            this.tab = tab;
        },
        externalAdd(form) {
            this.postProcess = true;
            axios.post('/media?repository=edusharing', {
                ...form,
                update_medium_id: !this.subscribeSelected, // edge-case for media-tab in curricula
            })
                .then((response) => {
                    this.globalStore.setSelectedMedia([response.data]);
                    this.add();
                })
                .catch((err) => {
                    console.log(err);
                });
        },
    },
    mounted() {
        this.globalStore.registerModal(this.$options.name);
        this.globalStore.$subscribe((mutation, state) => {
            if (state.modals[this.$options.name].show && !state.modals[this.$options.name].lock) {
                this.globalStore.lockModal(this.$options.name);
                this.reset();

                const params = state.modals[this.$options.name].params;

                this.postProcess = false;
                this.subscribeSelected = params.subscribeSelected;
                this.callback = params.callback ?? this.callback;
                this.callbackId = params.callbackId;
                this.accept = params.accept;
                this.subscribable_type = params.subscribable_type;
                this.subscribable_id = params.subscribable_id;
                this.currentStatus = STATUS_INITIAL;

                this.form.populate(params);

                if (this.isAdmin) {
                    this.$nextTick(() => {
                        this.dt = this.$refs.datatable.dt;
                        this.dt.on('select deselect', (e, dt) => {
                            let selection = this.dt.rows({page: 'current'}).data()[dt[0][0]];
                            this.globalStore.addSelectedMedia(selection);
                        });
                    });
                }
            }
        });

        this.$eventHub.on('external_add', form => this.externalAdd(form));
    },
    watch: {
        search: function(newValue) {
            const localTimeoutId = setTimeout(() => {
                if (this.searchTimeoutId === localTimeoutId) this.dt.search(newValue).draw();
            }, 300);

            this.searchTimeoutId = localTimeoutId;
        },
    },
    computed: {
        isAdmin() {
            return this.checkPermission('is_admin');
        },
        isInitial() {
            return this.currentStatus === STATUS_INITIAL;
        },
        isSaving() {
            return this.currentStatus === STATUS_SAVING;
        },
        isSuccess() {
            return this.currentStatus === STATUS_SUCCESS;
        },
        isFailed() {
            return this.currentStatus === STATUS_FAILED;
        }
    },
}
</script>
<style lang="scss">
.dropbox {
    outline: 2px dashed grey; /* the dash box */
    padding: 10px 10px;
    background: #fbfbfc;
    min-height: 200px; /* minimum height */
    position: relative;
    cursor: pointer;
}

.input-file {
    opacity: 0; /* invisible but it's there! */
    width: 100%;
    height: 200px;
    position: absolute;
    cursor: pointer;
}

.dropbox:hover {
    background: #f7f6f8; /* when mouse over to the drop zone, change color */
}

.dropbox p {
    font-size: 1em;
    text-align: center;
    padding: 50px 0;
}
</style>