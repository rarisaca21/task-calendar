<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import {
  Button,
  Card,
  Empty,
  Modal,
  Form,
  Input,
  Popconfirm,
  Tag,
  message,
} from 'ant-design-vue'
import { usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const page = usePage()

const isAdmin = computed(() => page.props.auth?.user?.role === 'admin')
const currentUser = computed(() => page.props.auth?.user ?? null)

const props = defineProps({
  ownedProjects: {
    type: Array,
    default: () => [],
  },
  assignedProjects: {
    type: Array,
    default: () => [],
  },
  users: {
    type: Array,
    default: () => [],
  },
})

//const { message } = App.useApp()

const modalOpen = ref(false)
const editingProject = ref(null)

const form = useForm({
  name: '',
  description: '',
  color: '#1677ff',
  user_ids: [],
})

const openCreateModal = () => {
  editingProject.value = null

  form.reset()
  form.clearErrors()

  form.name = ''
  form.description = ''
  form.color = '#1677ff'

  form.user_ids = currentUser.value ? [currentUser.value.id] : []

  modalOpen.value = true
}

const openEditModal = (project) => {
    editingProject.value = project

    form.clearErrors()

    form.name = project.name
    form.description = project.description || ''
    form.color = project.color || '#1677ff'

    // 🔥 CLAVE
    form.user_ids = project.users?.map(u => u.id) || []

    modalOpen.value = true
}

const closeModal = () => {
  modalOpen.value = false
  editingProject.value = null
  form.clearErrors()
}

const saveProject = () => {
  if (editingProject.value) {
    form.put(route('projects.update', editingProject.value.id), {
      preserveScroll: true,
      onSuccess: () => {
        message.success('Proyecto actualizado')
        closeModal()
      },
    })

    return
  }

  form.post(route('projects.store'), {
    preserveScroll: true,
    onSuccess: () => {
      message.success('Proyecto creado')
      closeModal()
    },
  })
}

const deleteProject = (project) => {
  router.delete(route('projects.destroy', project.id), {
    preserveScroll: true,
    onSuccess: () => {
      message.success('Proyecto eliminado')
    },
    onError: () => {
      message.error('No se pudo eliminar el proyecto')
    },
  })
}

const openProject = (project) => {
  router.visit(route('projects.calendar', project.id))
}

const colorValue = () => {
  if (!form.color) return '#1677ff'
  return form.color
}

const openKanban = (project) => {
  router.visit(route('projects.kanban', project.id))
}
</script>

<template>
    <AppLayout title="Mis proyectos">
        <div class="px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <div class="mx-auto max-w-7xl">
                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 class="text-3xl font-bold text-gray-900">Mis proyectos</h1>
                            <p class="mt-1 text-sm text-gray-500">
                            Gestiona tus proyectos y entra al calendario de cada uno.
                            </p>
                        </div>

                        <Button
                        v-if="isAdmin"
                        type="primary"
                        size="large"
                        @click="openCreateModal"
                        >
                            Nuevo proyecto
                        </Button>
                    </div>

                    <section class="mb-10">
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-xl font-semibold text-gray-800">
                            Proyectos creados por mí
                            </h2>

                            <Tag color="blue">
                            {{ ownedProjects.length }}
                            </Tag>
                        </div>

                        <div v-if="ownedProjects.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <Card
                            v-for="project in ownedProjects"
                            :key="project.id"
                            class="transition hover:shadow-md"
                            >
                            <template #title>
                                <div class="flex items-center gap-3">
                                <span
                                    class="h-3 w-3 rounded-full"
                                    :style="{ backgroundColor: project.color || '#1677ff' }"
                                />
                                <span>{{ project.name }}</span>
                                </div>
                            </template>

                            <p class="line-clamp-2 min-h-[40px] text-sm text-gray-500">
                                {{ project.description || 'Sin descripción' }}
                            </p>

                            <div class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                                <Button type="primary" @click="openProject(project)" class="w-full sm:w-auto">
                                    Abrir
                                </Button>
                                <Button @click.stop="openKanban(project)" class="w-full sm:w-auto">
                                    Kanban
                                </Button>
                                <Button
                                    v-if="isAdmin"
                                    @click="openEditModal(project)" class="w-full sm:w-auto"
                                >
                                    Editar
                                </Button>

                                <Popconfirm
                                title="¿Eliminar este proyecto?"
                                description="Solo se eliminará si no tiene tareas."
                                ok-text="Sí, eliminar"
                                cancel-text="Cancelar"
                                @confirm="deleteProject(project)"
                                >
                                <Button danger class="w-full sm:w-auto">
                                    Eliminar
                                </Button>
                                </Popconfirm>
                            </div>
                            </Card>
                        </div>

                        <Empty
                            v-else
                            description="Todavía no tienes proyectos creados"
                            class="rounded-xl border border-dashed bg-white py-10"
                        />
                    </section>

                    <section>
                        <div class="mb-4 flex items-center justify-between">
                            <h2 class="text-xl font-semibold text-gray-800">
                            Proyectos asignados a mí
                            </h2>

                            <Tag color="green">
                            {{ assignedProjects.length }}
                            </Tag>
                        </div>

                        <div v-if="assignedProjects.length" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <Card
                            v-for="project in assignedProjects"
                            :key="project.id"
                            class="transition hover:shadow-md"
                            >
                            <template #title>
                                <div class="flex items-center gap-3">
                                <span
                                    class="h-3 w-3 rounded-full"
                                    :style="{ backgroundColor: project.color || '#1677ff' }"
                                />
                                <span>{{ project.name }}</span>
                                </div>
                            </template>

                            <p class="min-h-[48px] text-sm text-gray-500">
                                {{ project.description || 'Sin descripción' }}
                            </p>

                            <p class="mb-4 text-xs text-gray-400">
                                Creador: {{ project.owner?.name || 'Sin propietario' }}
                            </p>

                            <div class="mt-4 grid grid-cols-2 gap-2 sm:flex">
                                <Button type="primary" @click="openProject(project)" class="w-full sm:w-auto">
                                    Abrir
                                </Button>
                                <Button @click="openKanban(project)" class="w-full sm:w-auto">
                                    Kanban
                                </Button>
                            </div>
                            </Card>
                        </div>

                        <Empty
                            v-else
                            description="No tienes proyectos asignados"
                            class="rounded-xl border border-dashed bg-white py-10"
                        />
                    </section>
                </div>

                <Modal
                    v-model:open="modalOpen"
                    :title="editingProject ? 'Editar proyecto' : 'Nuevo proyecto'"
                    ok-text="Guardar"
                    cancel-text="Cancelar"
                    :confirm-loading="form.processing"
                    @ok="saveProject"
                    @cancel="closeModal"
                >
                    <Form layout="vertical">
                    <Form.Item
                        label="Nombre"
                        :validate-status="form.errors.name ? 'error' : ''"
                        :help="form.errors.name"
                    >
                        <Input
                        v-model:value="form.name"
                        placeholder="Ejemplo: Proyecto inmobiliario"
                        />
                    </Form.Item>

                    <Form.Item
                        label="Descripción"
                        :validate-status="form.errors.description ? 'error' : ''"
                        :help="form.errors.description"
                    >
                        <Input.TextArea
                        v-model:value="form.description"
                        placeholder="Descripción breve del proyecto"
                        :rows="3"
                        />
                    </Form.Item>

                    <Form.Item
                        label="Color"
                        :validate-status="form.errors.color ? 'error' : ''"
                        :help="form.errors.color"
                    >
                        <div class="flex items-center gap-3">

                        <Input
                            v-model:value="form.color"
                            placeholder="#1677ff"
                        />
                        </div>
                    </Form.Item>

                    <Form.Item label="Usuarios asignados">
                        <a-select
                            v-model:value="form.user_ids"
                            mode="multiple"
                            placeholder="Selecciona usuarios"
                            :options="users.map(u => ({
                                value: u.id,
                                label: `${u.name}`
                            }))"
                        />
                        </Form.Item>
                    </Form>
                </Modal>
            </div>
        </div>
    </AppLayout>
</template>
