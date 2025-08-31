<script setup>
import Modal from "@/Components/Modal.vue";
import SecondaryButton from "@/Components/SecondaryButton.vue";
import DangerButton from "@/Components/DangerButton.vue";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: "تأكيد الحذف",
    },
    message: {
        type: String,
        default:
            "هل أنت متأكد من أنك تريد حذف هذا العنصر؟ لا يمكن التراجع عن هذه العملية.",
    },
});

const emit = defineEmits(["close", "confirm"]);

const closeModal = () => {
    emit("close");
};

const confirmDeletion = () => {
    emit("confirm");
};
</script>

<template>
    <Modal :show="show" @close="closeModal" max-width="lg">
        <div class="p-6">
            <h2 class="text-lg font-medium text-gray-900">
                {{ title }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ message }}
            </p>

            <div class="mt-6 flex justify-end">
                <SecondaryButton @click="closeModal"> إلغاء </SecondaryButton>

                <DangerButton class="ms-3" @click="confirmDeletion">
                    نعم، قم بالحذف
                </DangerButton>
            </div>
        </div>
    </Modal>
</template>
