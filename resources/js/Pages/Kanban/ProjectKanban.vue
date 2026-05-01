<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, ref, onMounted } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import {
    Select,
    Card,
    Tag,
    Avatar,
    Empty,
    Button,
} from 'ant-design-vue'
import { EyeOutlined } from '@ant-design/icons-vue'
import { Modal, Input } from 'ant-design-vue'

const detailModalOpen = ref(false)
const selectedTask = ref(null)
const commentText = ref('')

const openTaskDetail = (task) => {
    selectedTask.value = task
    commentText.value = ''
    detailModalOpen.value = true
}

const closeTaskDetail = () => {
    detailModalOpen.value = false
    selectedTask.value = null
    commentText.value = ''
}

const sendComment = () => {
    if (!commentText.value.trim() || !selectedTask.value) return

    router.post(route('tasks.comments.store', selectedTask.value.id), {
        comment: commentText.value,
    }, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            commentText.value = ''
            router.reload({
                only: ['tasks'],
                preserveScroll: true,
            })
        },
    })
}

const draggedTask = ref(null)
const apiUsers = ref([])
const loadingUsers = ref(false)
const selectedStatusFilter = ref('all')

const statusColors = {
    all: 'gray',
    pending: 'gold',
    in_progress: 'blue',
    done: 'green',
    overdue: 'red',
}

const getButtonClass = (key) => {
    const isActive = selectedStatusFilter.value === key

    return {
        'border-yellow-400 text-yellow-600': key === 'pending' && isActive,
        'border-blue-400 text-blue-600': key === 'in_progress' && isActive,
        'border-green-400 text-green-600': key === 'done' && isActive,
        'border-red-400 text-red-600': key === 'overdue' && isActive,
        'border-gray-400 text-gray-600': key === 'all' && isActive,
    }
}
const getStatusTag = (task) => {
    if (isOverdue(task)) {
        return { label: 'Vencida', color: 'red' }
    }

    if (task.status === 'pending') {
        return { label: 'Pendiente', color: 'gold' }
    }

    if (task.status === 'in_progress') {
        return { label: 'En proceso', color: 'blue' }
    }

    if (task.status === 'done') {
        return { label: 'Completada', color: 'green' }
    }

    return { label: 'Sin estado', color: 'default' }
}

const isOverdue = (task) => {
    if (!task.end_at) return false
    if (task.status === 'done') return false

    return new Date(task.end_at) < new Date()
}

const fetchUsers = async () => {
    loadingUsers.value = true

    try {
        const response = await fetch(route('api.users.index'), {
            headers: {
                Accept: 'application/json',
            },
        })

        const data = await response.json()

        apiUsers.value = data.users || []
    } catch (error) {
        console.error('Error cargando usuarios', error)
    } finally {
        loadingUsers.value = false
    }
}

onMounted(() => {
    fetchUsers()
})

const props = defineProps({
    project: Object,
    tasks: {
        type: Array,
        default: () => [],
    },
    users: Array,
})

const columns = [
    { key: 'pending', title: 'Pendiente' },
    { key: 'in_progress', title: 'En progreso' },
    { key: 'done', title: 'Completada' },
]

const getTasksByStatus = (status) => {
    return filteredTasks.value.filter(task => task.status === status)
}

const getUserInitials = (user) => {
    if (!user?.name) return '?'

    return user.name
        .split(' ')
        .map(p => p[0])
        .join('')
        .slice(0, 2)
        .toUpperCase()
}

const startDrag = (task, event) => {
    if (!canMoveTask(task)) {
        event.preventDefault()
        return
    }

    draggedTask.value = task

    const card = event.currentTarget
    const clone = card.cloneNode(true)

    clone.style.position = 'fixed'
    clone.style.top = '-1000px'
    clone.style.left = '-1000px'
    clone.style.width = `${card.offsetWidth}px`
    clone.style.opacity = '1'
    clone.style.background = '#fff'
    clone.style.pointerEvents = 'none'
    clone.style.zIndex = '9999'
    clone.style.boxShadow = '0 12px 30px rgba(15, 23, 42, 0.18)'
    clone.style.borderRadius = '12px'

    document.body.appendChild(clone)

    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', String(task.id))
    event.dataTransfer.setDragImage(clone, 20, 20)

    setTimeout(() => {
        clone.remove()
    }, 0)
}

const dropTask = (status) => {

    if (!draggedTask.value) return

    if (draggedTask.value.status === status) {
        draggedTask.value = null
        return
    }

    router.patch(route('tasks.status', draggedTask.value.id), {
        status,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            draggedTask.value = null
        },
        onError: () => {
            draggedTask.value = null
        },
    })
}
const selectedUserFilter = ref('all')

const filteredTasks = computed(() => {
    let result = props.tasks || []

    if (selectedUserFilter.value === 'unassigned') {
        result = result.filter(task => !task.assigned_user_id)
    } else if (selectedUserFilter.value !== 'all') {
        result = result.filter(task => {
            return Number(task.assigned_user_id) === Number(selectedUserFilter.value)
        })
    }

    if (selectedStatusFilter.value === 'pending') {
        result = result.filter(task => task.status === 'pending')
    }

    if (selectedStatusFilter.value === 'in_progress') {
        result = result.filter(task => task.status === 'in_progress')
    }

    if (selectedStatusFilter.value === 'done') {
        result = result.filter(task => task.status === 'done')
    }

    if (selectedStatusFilter.value === 'overdue') {
        result = result.filter(task => isOverdue(task))
    }

    return result
})

const formatTaskDate = (value) => {
    if (!value) return 'Sin fecha'

    const date = new Date(value)

    if (Number.isNaN(date.getTime())) return 'Sin fecha'

    return date.toLocaleDateString('es-PE', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }) + ' · ' + date.toLocaleTimeString('es-PE', {
        hour: '2-digit',
        minute: '2-digit',
    })
}
const page = usePage()
const canMoveTask = (task) => {
     const userId = page.props.auth?.user?.id

    return Number(task.user_id) === Number(userId)
        || Number(task.assigned_user_id) === Number(userId)
}
</script>

<template>
    <AppLayout :title="project.name + ' - Kanban'">

        <div class="p-4 md:p-6">
            <div class="mb-6 grid gap-4 lg:grid-cols-[1fr_280px] lg:items-end">
                <div>
                    <h1 class="text-2xl font-bold">Kanban</h1>
                    <p class="text-gray-500 text-sm">
                        Gestión visual de tareas por estado
                    </p>
                </div>

                <div class="w-full md:w-72">
                    <label class="mb-1 block text-xs font-medium text-gray-500">
                        Filtrar por usuario
                    </label>

                    <a-select
                        v-model:value="selectedUserFilter"
                        class="w-full"
                        placeholder="Filtrar por usuario"
                    >
                        <a-select-option value="all">
                            Todos los usuarios
                        </a-select-option>

                        <a-select-option value="unassigned">
                            Sin asignar
                        </a-select-option>

                        <a-select-option
                            v-for="user in apiUsers"
                            :key="user.id"
                            :value="user.id"
                        >
                            {{ user.name }}
                        </a-select-option>
                    </a-select>
                </div>

                <div class="flex flex-wrap gap-2 lg:col-span-2">

                    <!-- Todas -->
                    <a-button
                        size="small"
                        :type="selectedStatusFilter === 'all' ? 'primary' : 'default'"
                        @click="selectedStatusFilter = 'all'"
                    >
                        <span class="mr-1 text-gray-400">●</span>
                        Todas
                    </a-button>

                    <!-- Pendiente -->
                    <a-button
                        size="small"
                        :type="selectedStatusFilter === 'pending' ? 'primary' : 'default'"
                        @click="selectedStatusFilter = 'pending'"
                    >
                        <span class="mr-1 text-yellow-500">●</span>
                        Creadas
                    </a-button>

                    <!-- En proceso -->
                    <a-button
                        size="small"
                        :type="selectedStatusFilter === 'in_progress' ? 'primary' : 'default'"
                        @click="selectedStatusFilter = 'in_progress'"
                    >
                        <span class="mr-1 text-blue-500">●</span>
                        En proceso
                    </a-button>

                    <!-- Completadas -->
                    <a-button
                        size="small"
                        :type="selectedStatusFilter === 'done' ? 'primary' : 'default'"
                        @click="selectedStatusFilter = 'done'"
                    >
                        <span class="mr-1 text-green-500">●</span>
                        Completadas
                    </a-button>

                    <!-- Vencidas -->
                    <a-button
                        size="small"
                        danger
                        :type="selectedStatusFilter === 'overdue' ? 'primary' : 'default'"
                        @click="selectedStatusFilter = 'overdue'"
                    >
                        <span class="mr-1 text-red-500">●</span>
                        Vencidas
                    </a-button>

                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

                <div
                    v-for="column in columns"
                    :key="column.key"
                    class="rounded-xl border bg-gray-50 p-3 min-h-[220px] lg:min-h-[400px]"
                    @dragover.prevent
                    @drop="dropTask(column.key)"
                >
                    <!-- Header columna -->
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-700">
                            {{ column.title }}
                        </h2>

                        <span class="text-xs text-gray-500">
                            {{ getTasksByStatus(column.key).length }}
                        </span>
                    </div>

                    <!-- Tareas -->
                    <div class="space-y-3">
                        <a-empty
                            v-if="getTasksByStatus(column.key).length === 0"
                            description="Sin tareas"
                            :image="Empty.PRESENTED_IMAGE_SIMPLE"
                        />
                        <a-card
                            v-for="task in getTasksByStatus(column.key)"
                            :key="task.id"
                            :draggable="canMoveTask(task)"
                            :class="[
                                'relative rounded-lg bg-white p-3 border transition-all duration-150',
                                canMoveTask(task) ? 'cursor-move hover:shadow-md' : 'cursor-not-allowed opacity-75',
                                draggedTask?.id === task.id
                                    ? 'ring-2 ring-blue-400 scale-[1.02] shadow-lg opacity-100'
                                    : ''
                            ]"
                            size="small"
                            @dragstart="startDrag(task, $event)"
                            @dragend="draggedTask = null"
                        >
                            <div
                                v-if="!canMoveTask(task)"
                                class="mt-2 text-[11px] text-gray-400"
                            >
                                Solo el creador puede mover esta tarea
                            </div>
                            <div class="space-y-2 pb-6">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="font-semibold text-gray-800">
                                        <a-button
                                        type="text"
                                        size="small"
                                        @click.stop="openTaskDetail(task)"
                                    >
                                        <EyeOutlined />
                                    </a-button>
                                        {{ task.title }}
                                    </div>

                                    <a-tag v-if="task.type === 'activity'" color="green">
                                        Actividad
                                    </a-tag>

                                    <a-tag v-else color="blue">
                                        Tarea
                                    </a-tag>
                                </div>

                                <div class="text-xs text-gray-500">
                                    {{ formatTaskDate(task.start_at) }}
                                </div>

                                <div
                                    v-if="task.assigned_user"
                                    class="flex items-center gap-2 pt-1"
                                >
                                    <a-avatar size="small">
                                        {{ getUserInitials(task.assigned_user) }}
                                    </a-avatar>

                                    <span class="truncate text-xs text-gray-600">
                                        {{ task.assigned_user.name }}
                                    </span>
                                </div>

                                <div v-else class="text-xs text-gray-400">
                                    Sin asignar
                                </div>
                            </div>
                            <div class="absolute bottom-2 right-2">
                                <a-tag
                                    :color="getStatusTag(task).color"
                                    class="text-[10px] px-2 py-0.5"
                                >
                                    {{ getStatusTag(task).label }}
                                </a-tag>
                            </div>
                        </a-card>

                    </div>
                </div>

            </div>
        </div>

    </AppLayout>
    <a-modal
        v-model:open="detailModalOpen"
        :width="720"
        wrap-class-name="task-detail-modal"
        title="Detalle"
        :footer="null"
    >
        <div v-if="selectedTask" class="space-y-5">
            <div>
                <h2 class="text-xl font-bold">
                    {{ selectedTask.title }}
                </h2>

                <p class="text-sm text-gray-500">
                    {{ selectedTask.type === 'activity' ? 'Actividad' : 'Tarea' }}
                </p>
            </div>

            <div class="grid gap-3 md:grid-cols-2">
                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-xs text-gray-500">Inicio</div>
                    <div class="font-medium">{{ formatTaskDate(selectedTask.start_at) }}</div>
                </div>

                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-xs text-gray-500">Fin</div>
                    <div class="font-medium">{{ formatTaskDate(selectedTask.end_at) }}</div>
                </div>

                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-xs text-gray-500">Asignado a</div>
                    <div class="font-medium">
                        {{ selectedTask.assigned_user?.name || 'Sin asignar' }}
                    </div>
                </div>

                <div class="rounded-lg bg-gray-50 p-3">
                    <div class="text-xs text-gray-500">Estado</div>
                    <div class="font-medium">
                        {{ getStatusTag(selectedTask).label }}
                    </div>
                </div>
            </div>

            <div>
                <div class="mb-1 text-sm font-semibold">Descripción</div>
                <div class="rounded-lg border bg-white p-3 text-sm text-gray-700">
                    {{ selectedTask.description || 'Sin descripción' }}
                </div>
            </div>

            <div>
                <div class="mb-2 text-sm font-semibold">Comentarios</div>

                <div class="max-h-64 space-y-3 overflow-y-auto rounded-lg border bg-gray-50 p-3">
                    <div
                        v-for="comment in selectedTask.comments || []"
                        :key="comment.id"
                        class="rounded-lg bg-white p-3 shadow-sm"
                    >
                        <div class="mb-1 flex items-center justify-between">
                            <span class="text-sm font-semibold">
                                {{ comment.user?.name || 'Usuario' }}
                            </span>

                            <span class="text-xs text-gray-400">
                                {{ formatTaskDate(comment.created_at) }}
                            </span>
                        </div>

                        <div class="text-sm text-gray-700">
                            {{ comment.comment }}
                        </div>
                    </div>

                    <div
                        v-if="!selectedTask.comments || selectedTask.comments.length === 0"
                        class="text-center text-sm text-gray-400"
                    >
                        Aún no hay comentarios.
                    </div>
                </div>

                <div class="mt-3 flex gap-2">
                    <a-input
                        v-model:value="commentText"
                        placeholder="Escribe un comentario..."
                        @pressEnter="sendComment"
                    />

                    <a-button type="primary" @click="sendComment">
                        Enviar
                    </a-button>
                </div>
            </div>
        </div>
    </a-modal>
</template>
<style>
@media (max-width: 640px) {
  .task-detail-modal .ant-modal {
    max-width: calc(100vw - 24px);
    margin: 12px auto;
  }

  .task-detail-modal .ant-modal-content {
    border-radius: 14px;
  }
}
</style>
