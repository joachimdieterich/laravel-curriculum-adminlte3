<template>
<div>
    <template v-if="format == 'list'">
        <div class="d-flex flex-column bg-white border border-top-0 rounded-bottom-2">
            <div v-if="subscriptions.length === 0"
                class="text-bold text-center fs-6 p-2"
            >
                Keine Medien hinterlegt
            </div>

            <template v-for="(subscription, index) in subscriptions">
                <hr v-if="index > 0" class="m-0">

                <div
                    class="d-flex align-items-center p-2 ps-0 bg-hover-secondary pointer"
                    @click="show(subscription.medium)"
                >
                    <i class="mx-2" :class="[iconCss(subscription.medium.mime_type)]"></i>
                    <span class="line-clamp">{{ subscription.medium.title }}</span>
                    <button v-if="$userId == subscription.owner_id || checkPermission('is_admin')"
                        v-permission="'medium_delete'"
                        class="btn btn-icon mx-2"
                        @click.stop="destroy(subscription)"
                    >
                        <i class="fa fa-trash text-danger"></i>
                    </button>
                    <License :licenseId="subscription.medium.license_id"/>
                </div>
            </template>

            <template v-if="url == '/mediumSubscriptions' && (editable || checkPermission('is_admin'))">
                <hr class="m-0">
                <div
                    v-permission="'medium_create'"
                    class="d-flex align-items-center p-2 ps-0 bg-hover-secondary pointer"
                    @click="addMedia()"
                >
                    <i class="fa fa-plus mx-2"></i>{{ trans('global.medium.add')}}
                </div>
            </template>
        </div>
    </template>

    <div v-else
        v-for="subscription in subscriptions"
        :id="'medium_' + subscription.medium.id"
        class="box box-objective pointer p-0 my-1"
        style="height: 300px !important; min-width: 200px !important; background-size: 100%, 50%;"
        :style="{ 'background-image': 'url(/media/' + subscription.medium.id + ')' }"
        @click="show(subscription.medium)"
    >
        <div class="symbol"
            style="position: absolute;
                padding: 6px;
                z-index: 1;
                width: 30px;
                height: 40px;
                background-color: #0583C9;
                top: 0;
                font-size: 1.2em;
                left: 10px;
            "
        >
            <i v-if="subscription.medium.mime_type === 'pdf'" class="fa fa-file-pdf text-white pt-2"></i>
            <i v-if="subscription.medium.mime_type === 'url'" class="fa fa-link text-white pt-2"></i>
            <i v-else class="fa fa-photo-video text-white pt-2"></i>
        </div>

        <i v-if="subscription.medium.mime_type === 'pdf'" class="far fa-file-pdf text-primary text-center pt-2"
            style="position: absolute; top: 0; height: 150px !important; width: 100%; font-size:800%;"
        ></i>
        <i v-if="subscription.medium.mime_type === 'url'" class="fa fa-link text-primary text-center pt-2"
            style="position: absolute; top: 0; height: 150px !important; width: 100%; font-size:800%;"
        ></i>
        <span
            v-permission="'medium_delete'"
            class="p-1 pointer_hand"
            accesskey=""
            style="position: absolute; top: 0; height: 30px; width:100%;"
        >
            <button
                :id="'delete-medium' + subscription.medium.id"
                type="submit"
                class="btn btn-danger btn-sm pull-right"
                @click.stop="unlinkMedium(subscription);"
            >
                <small>
                    <i class="fa fa-unlink"></i>
                </small>
            </button>
        </span>
        <span
            class="bg-white text-center p-1 overflow-auto "
            style="position: absolute; bottom: 0; height: 150px; width:100%;"
        >
            <h6 class="events-heading pt-1 hyphens" v-html="subscription.medium.title"></h6>
            <p class=" text-muted small" v-html="subscription.medium.description"></p>
        </span>
    </div>
</div>
</template>
<script>
import License from '../uiElements/License.vue';

export default {
    components: { License },
    props: {
        subscription: {
            type: Object,
            default: null,
        },
        subscribable_type: {
            type: String,
            default: null,
        },
        subscribable_id: {
            type: Number,
            default: null,
        },
        public: {
            type: Boolean,
            default: false,
        },
        format: {
            type: String,
            default: null,
        },
        url: {
            type: String,
            default: '/mediumSubscriptions',
        },
        editable: {
            type: Boolean,
            default: true,
        },
        blacklist: {
            type: Array,
            default: () => [],
        },
    },
    data() {
        return {
            component_id: this.$.uid,
            subscriptions: [],
        }
    },
    methods: {
        loader() {
            axios.get(this.url + '?subscribable_type=' + this.subscribable_type + '&subscribable_id=' + this.subscribable_id)
            .then(response => {
                this.subscriptions = response.data.message.filter(
                    subscription => !this.blacklist.includes(subscription.medium_id)
                );
            }).catch(e => {
                console.log(e);
            });
        },
        show(mediumObject) {
            window.open('/media/' + mediumObject.id + '?content=true', '_blank');
        },
        addMedia() {
            this.globalStore.showModal('medium-modal', {
                subscribeSelected: true,
                subscribable_type: this.subscribable_type,
                subscribable_id: this.subscribable_id,
                public: this.public ? 1 : 0,
                callbackId: this.component_id
            });
        },
        async unlinkMedium(subscription) { //id of external reference and value in db
            try {
                await axios.post(this.url + '/destroy', subscription).data;
            } catch (e) {
                console.log(e)
            }
            const index = this.subscriptions.indexOf(subscription);
            this.subscriptions.splice(index, 1);
        },
        iconCss(mimeType) {
            switch (true) {
                case mimeType.startsWith("image"):
                    return "fa fa-file-image";
                case mimeType.startsWith("video"):
                    return "fa fa-file-video";
                case mimeType.startsWith("application/pdf"):
                    return "fa fa-file-pdf";
                default:
                    return "fa fa-file";
            }
        },
        destroy(subscription) {
            axios.post('/mediumSubscriptions/destroy', {
                medium_id: subscription.medium_id,
                subscribable_id: subscription.subscribable_id,
                subscribable_type: subscription.subscribable_type,
                additional_data: true, // hack to skip setting medium_id of model to null
            })
            .then((response) => {
                this.loader();
            })
            .catch((e) => {
                console.log(e)
            });
        },
    },
    watch: {
        subscribable_id() {
            this.subscriptions = [];
            this.loader();
        },
    },
    mounted() {
        this.loader();

        this.$eventHub.on('medium-added', (e) => {
            if (this.component_id == e.id) {
                this.loader();
            }
        });
    },
}
</script>