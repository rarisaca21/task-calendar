<script setup>



import { computed, ref, watch } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { onMounted, onBeforeUnmount } from 'vue'
import { message, Select } from 'ant-design-vue'
import { Link } from '@inertiajs/vue3'


const isMobile = ref(false)


const SCROLLBAR_WIDTH = 14
const checkIsMobile = () => {
    isMobile.value = window.innerWidth < 768
}
const props = defineProps({
    tasks: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({
            view: 'month',
            month: new Date().getMonth() + 1,
            year: new Date().getFullYear(),
            date: new Date().toISOString().slice(0, 10),
        }),
    },
    users: {
        type: Array,
        default: () => [],
    },
    authUser: {
        type: Object,
        default: null,
    },
    project: {
        type: Object,
        default: null,
    }
})

const calendarRoute = (params = {}) => {
    return route('projects.calendar', {
        project: props.project.id,
        ...params,
    })
}

const parseLocalDate = (value) => {
    if (!value) return new Date()

    if (value instanceof Date) return new Date(value)

    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        const [year, month, day] = value.split('-').map(Number)
        return new Date(year, month - 1, day)
    }

    return new Date(value)
}

const currentView = computed(() => props.filters.view || 'month')
const currentDate = computed(() => parseLocalDate(props.filters.date))
const showModal = ref(false)
const selectedDate = ref(null)
const isEditing = ref(false)
const editingTaskId = ref(null)
const newSubtask = ref('')
const activeView = computed(() => props.filters.view || 'month')
/*
watch(
    () => props.filters.date,
    (value) => {
        if (value) {
            currentDate.value = parseLocalDate(value)
        }
    },
    { immediate: true }
)*/

const quickForm = useForm({
    title: '',
    description: '',
    type: 'task',
    status: 'pending',
    start_at: '',
    end_at: '',
    is_recurring: false,
    recurrence_type: '',
    recurrence_interval: '',
    recurrence_start_date: '',
    assigned_user_id: '',
})

const modalForm = useForm({
    project_id: props.project?.id ?? null,
    title: '',
    description: '',
    type: 'task',
    status: 'pending',
    start_at: '',
    end_at: '',
    is_recurring: false,
    recurrence_type: '',
    recurrence_interval: '',
    recurrence_start_date: '',
    assigned_user_id: '',
})

const openCreateModal = (date = null) => {
  form.reset()

  form.project_id = props.project.id
  form.title = ''
  form.description = ''
  form.type = 'task'
  form.status = 'pending'
  form.assigned_user_id = null

  if (date) {
    form.start_datetime = date.start
    form.end_datetime = date.end
  }

  showModal.value = true
}

const showQuickRecurrenceFields = computed(() => {
    return quickForm.type === 'task' && quickForm.is_recurring
})

const showModalRecurrenceFields = computed(() => {
    return modalForm.type === 'task' && modalForm.is_recurring
})

const monthNames = [
    'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
]

const weekDays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom']

const selectedMonth = computed(() => Number(props.filters.month))
const selectedYear = computed(() => Number(props.filters.year))

const tasksCount = computed(() => filteredTasks.value.length)

const calendarTitle = computed(() => {
    return `${monthNames[selectedMonth.value - 1]} ${selectedYear.value}`
})

const isModalTask = computed(() => modalForm.type === 'task')
const isQuickTask = computed(() => quickForm.type === 'task')

const submitQuickTask = () => {
    quickForm.type = quickForm.type || 'task'

    const payload = {
        ...quickForm.data(),
        assigned_user_id: modalForm.assigned_user_id || null,
        start_at: toMysqlDateTime(quickForm.start_at),
        end_at: quickForm.type === 'task' ? toMysqlDateTime(quickForm.end_at) : null,
        recurrence_start_date: quickForm.recurrence_start_date || null,
    }

    router.post('/tasks', payload, {
        preserveScroll: true,
        onSuccess: () => {
            quickForm.reset()
            quickForm.type = 'task'
            quickForm.status = 'pending'
        },
    })
}

const submitModalTask = () => {
    modalForm.type = modalForm.type || 'task'

    const payload = {
        ...modalForm.data(),
        assigned_user_id: modalForm.assigned_user_id || null,
        start_at: toMysqlDateTime(modalForm.start_at),
        end_at: modalForm.type === 'task' ? toMysqlDateTime(modalForm.end_at) : null,
        recurrence_start_date: modalForm.recurrence_start_date || null,
    }

    if (isEditing.value) {
        router.put(`/tasks/${editingTaskId.value}`, payload, {
            preserveScroll: true,
            onSuccess: () => {
                message.success('Tarea guardada correctamente')
                closeModal()
            }
        })
    } else {
        router.post('/tasks', payload, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        })
    }
}

const goToMonth = (month, year) => {
    const date = currentDate.value

    router.get(calendarRoute({
        view: 'month',
        month,
        year,
        date: formatDateKey(date),
    }), {}, {
        preserveState: true,
        preserveScroll: true,
    })
}



const dayViewTitle = computed(() => {
    return currentDate.value.toLocaleDateString('es-PE', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    })
})

const getTasksForCurrentDay = computed(() => {
    return filteredTasks.value.filter((task) => task && getTaskStartForDate(task, currentDate.value))
})



const goToToday = () => {

    goToCurrentView(new Date())

    /*
    const today = new Date()

    currentDate.value = today

    goToMonth(today.getMonth() + 1, today.getFullYear())*/
}



const calendarDays = computed(() => {
    const year = selectedYear.value
    const month = selectedMonth.value

    const firstDayOfMonth = new Date(year, month - 1, 1)
    const lastDayOfMonth = new Date(year, month, 0)

    let firstWeekDay = firstDayOfMonth.getDay()
    firstWeekDay = firstWeekDay === 0 ? 7 : firstWeekDay

    const daysInMonth = lastDayOfMonth.getDate()
    const days = []

    for (let i = firstWeekDay - 1; i > 0; i--) {
        const date = new Date(year, month - 1, 1 - i)
        days.push({
            date,
            dayNumber: date.getDate(),
            currentMonth: false,
        })
    }

    for (let day = 1; day <= daysInMonth; day++) {
        const date = new Date(year, month - 1, day)
        days.push({
            date,
            dayNumber: day,
            currentMonth: true,
        })
    }

    while (days.length % 7 !== 0) {
        const lastDate = days[days.length - 1].date
        const date = new Date(lastDate)
        date.setDate(date.getDate() + 1)

        days.push({
            date,
            dayNumber: date.getDate(),
            currentMonth: false,
        })
    }

    return days
})

const formatDateKey = (date) => {
    const d = date instanceof Date ? date : parseLocalDate(date)

    const year = d.getFullYear()
    const month = String(d.getMonth() + 1).padStart(2, '0')
    const day = String(d.getDate()).padStart(2, '0')

    return `${year}-${month}-${day}`
}

const formatDateTimeLocal = (date, hour = '09:00') => {
    const key = formatDateKey(date)
    return `${key}T${hour}`
}

const tasksByDate = computed(() => {
    const grouped = {}

    filteredTasks.value.forEach((task) => {
        if (!task.start_at) return

        const date = new Date(task.start_at)
        const key = formatDateKey(date)

        if (!grouped[key]) {
            grouped[key] = []
        }

        grouped[key].push(task)
    })

    return grouped
})

const getTasksForDay = (date) => {
    return filteredTasks.value.filter((task) => task && occursOnDate(task, date))
}

const isToday = (date) => {
    const today = new Date()

    return (
        date.getDate() === today.getDate() &&
        date.getMonth() === today.getMonth() &&
        date.getFullYear() === today.getFullYear()
    )
}

const formatHour = (dateString) => {
    if (!dateString) return ''

    const date = new Date(dateString)
    return date.toLocaleTimeString([], {
        hour: '2-digit',
        minute: '2-digit',
    })
}

const openDayModal = (date) => {
    selectedDate.value = date
    showModal.value = true
    isEditing.value = false
    editingTaskId.value = null

    modalForm.reset()

    modalForm.project_id = props.project?.id ?? null
    modalForm.title = ''
    modalForm.description = ''
    modalForm.type = 'task'
    modalForm.start_at = formatDateTimeLocal(date, '09:00')
    modalForm.end_at = formatDateTimeLocal(date, '10:00')
    modalForm.status = 'pending'
    modalForm.is_recurring = false
    modalForm.recurrence_type = ''
    modalForm.recurrence_interval = ''
    modalForm.recurrence_start_date = ''
    modalForm.assigned_user_id = null
}

const closeModal = () => {
    showModal.value = false
    selectedDate.value = null
    isEditing.value = false
    editingTaskId.value = null

    modalForm.reset()
    modalForm.type = 'task'
}

const formattedSelectedDate = computed(() => {
    if (!selectedDate.value) return ''

    return selectedDate.value.toLocaleDateString('es-PE', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    })
})


watch(
    () => [modalForm.type, modalForm.is_recurring],
    ([type, isRecurring]) => {
        if (type === 'activity') {
            modalForm.end_at = ''
            modalForm.is_recurring = false
            modalForm.recurrence_type = ''
            modalForm.recurrence_interval = ''
            modalForm.recurrence_start_date = ''
        }

        if (type === 'task' && !isRecurring) {
            modalForm.recurrence_type = ''
            modalForm.recurrence_interval = ''
            modalForm.recurrence_start_date = ''
        }

        if (type === 'task' && selectedDate.value && !modalForm.end_at) {
            modalForm.end_at = formatDateTimeLocal(selectedDate.value, '10:00')
        }
    }
)

watch(
    () => [quickForm.type, quickForm.is_recurring],
    ([type, isRecurring]) => {
        if (type === 'activity') {
            quickForm.end_at = ''
            quickForm.is_recurring = false
            quickForm.recurrence_type = ''
            quickForm.recurrence_interval = ''
            quickForm.recurrence_start_date = ''
        }

        if (type === 'task' && !isRecurring) {
            quickForm.recurrence_type = ''
            quickForm.recurrence_interval = ''
            quickForm.recurrence_start_date = ''
        }
    }
)



const openEditTask = (task) => {
    showModal.value = true
    isEditing.value = true
    editingTaskId.value = task.id
    selectedDate.value = task.start_at ? new Date(task.start_at) : null

    modalForm.reset()
    modalForm.project_id = task.project_id ?? props.project.id
    modalForm.title = task.title ?? ''
    modalForm.description = task.description ?? ''
    modalForm.type = task.type ?? 'task'
    modalForm.status = task.status ?? 'pending'

    modalForm.start_at = toDateTimeLocal(task.start_at)
    modalForm.end_at = toDateTimeLocal(task.end_at)

    modalForm.start_at = toDateTimeLocal(task.start_at)
    modalForm.end_at = toDateTimeLocal(task.end_at)
    modalForm.is_recurring = !!task.is_recurring
    modalForm.recurrence_type = task.recurrence_type ?? ''
    modalForm.recurrence_interval = task.recurrence_interval ?? ''
    modalForm.is_recurring = !!task.is_recurring
    modalForm.recurrence_type = task.recurrence_type ?? ''
    modalForm.recurrence_interval = task.recurrence_interval ?? ''
    modalForm.recurrence_start_date = task.recurrence_start_date
        ? String(task.recurrence_start_date).slice(0, 10)
        : ''
    modalForm.assigned_user_id = task.assigned_user_id ?? ''
}


const getEditingTask = computed(() => {
    if (!editingTaskId.value) return null
    return props.tasks.find(t => t.id === editingTaskId.value)
})

const addSubtask = () => {
    if (!newSubtask.value?.trim()) return

    router.post(
        `/tasks/${editingTaskId.value}/subtasks`,
        {
            title: newSubtask.value.trim(),
        },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                newSubtask.value = ''
                refreshTasksOnly()
            },
        }
    )
}

const toggleSubtask = (sub) => {
    router.put(
        `/subtasks/${sub.id}`,
        {
            title: sub.title,
            status: sub.status === 'done' ? 'pending' : 'done',
            end_at: sub.end_at ?? null,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                refreshTasksOnly()
            },
        }
    )
}

const deleteSubtask = (sub) => {
    router.delete(`/subtasks/${sub.id}`, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            refreshTasksOnly()
        },
    })
}

const refreshTasksOnly = () => {
    router.reload({
        only: ['tasks'],
        preserveState: true,
        preserveScroll: true,
    })
}

const toDateTimeLocal = (value) => {
    if (!value) return ''

    const date = value instanceof Date ? value : new Date(value)

    if (Number.isNaN(date.getTime())) return ''

    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')
    return `${year}-${month}-${day}T${hours}:${minutes}`
}

const toMysqlDateTime = (value) => {
    if (!value) return null

    return `${value.replace('T', ' ')}:00`
}

const startOfDay = (date) => {
    const d = new Date(date)
    d.setHours(0, 0, 0, 0)
    return d
}

const daysBetween = (a, b) => {
    const ms = startOfDay(b).getTime() - startOfDay(a).getTime()
    return Math.floor(ms / (1000 * 60 * 60 * 24))
}

const monthsBetween = (a, b) => {
    return (
        (b.getFullYear() - a.getFullYear()) * 12 +
        (b.getMonth() - a.getMonth())
    )
}

const yearsBetween = (a, b) => {
    return b.getFullYear() - a.getFullYear()
}

const occursOnDate = (task, date) => {
    if (!task || !task.start_at) return false

    const target = startOfDay(date)
    const taskStart = new Date(task.start_at)

    const firstOccurrence = task.recurrence_start_date
        ? startOfDay(new Date(task.recurrence_start_date))
        : startOfDay(taskStart)

    if (!task.is_recurring) {
        return formatDateKey(taskStart) === formatDateKey(target)
    }

    if (task.type !== 'task') return false
    if (!task.recurrence_type || !task.recurrence_interval) return false
    if (target < firstOccurrence) return false

    const interval = Number(task.recurrence_interval)

    if (task.recurrence_type === 'daily') {
        const diff = daysBetween(firstOccurrence, target)
        return diff >= 0 && diff % interval === 0
    }

    if (task.recurrence_type === 'weekly') {
        const diff = daysBetween(firstOccurrence, target)
        return diff >= 0 && diff % (7 * interval) === 0
    }

    if (task.recurrence_type === 'monthly') {
        if (target.getDate() !== firstOccurrence.getDate()) return false
        const diff = monthsBetween(firstOccurrence, target)
        return diff >= 0 && diff % interval === 0
    }

    if (task.recurrence_type === 'yearly') {
        if (
            target.getDate() !== firstOccurrence.getDate() ||
            target.getMonth() !== firstOccurrence.getMonth()
        ) {
            return false
        }

        const diff = yearsBetween(firstOccurrence, target)
        return diff >= 0 && diff % interval === 0
    }

    return false
}
const formatFullDate = (date) => {
    const d = new Date(date)

    return d.toLocaleDateString('es-PE', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    })
}

const calendarUrl = () => {
    return route('projects.calendar', props.project.id)
}

const goToMonthView = () => {
    const date = currentDate.value

    router.get(
        calendarUrl(),
        {
            view: 'month',
            month: date.getMonth() + 1,
            year: date.getFullYear(),
            date: formatDateKey(date),
        },
        {
            preserveScroll: true,
            preserveState: false,
        }
    )
}

const goToWeekView = () => {
    const date = currentDate.value

    router.get(
        calendarUrl(),
        {
            view: 'week',
            date: formatDateKey(date),
        },
        {
            preserveScroll: true,
            preserveState: false,
        }
    )
}

const goToDayView = () => {
    const date = currentDate.value

    router.get(
        calendarUrl(),
        {
            view: 'day',
            date: formatDateKey(date),
        },
        {
            preserveScroll: true,
            preserveState: false,
        }
    )
}

const previousPeriod = () => {
    const date = parseLocalDate(props.filters.date)

    if (currentView.value === 'day') {
        date.setDate(date.getDate() - 1)
    } else if (currentView.value === 'week') {
        date.setDate(date.getDate() - 7)
    } else {
        date.setMonth(date.getMonth() - 1)
    }

    goToCurrentView(date)
}

const nextPeriod = () => {
    const date = parseLocalDate(props.filters.date)

    if (currentView.value === 'day') {
        date.setDate(date.getDate() + 1)
    } else if (currentView.value === 'week') {
        date.setDate(date.getDate() + 7)
    } else {
        date.setMonth(date.getMonth() + 1)
    }

    goToCurrentView(date)
}

const currentDateLabel = computed(() => {
    const today = new Date()
    const current = currentDate.value

    const isSameDay =
        today.getFullYear() === current.getFullYear() &&
        today.getMonth() === current.getMonth() &&
        today.getDate() === current.getDate()

    if (isSameDay) {
        return 'Hoy'
    }

    return current.toLocaleDateString('es-PE', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    })
})
const deleteTask = (task) => {
    if (!confirm('¿Eliminar este registro?')) return

    router.delete(`/tasks/${task.id}`, {
        preserveScroll: true,
        preserveState: true,
    })
}

/*watch(
    () => [props.filters.month, props.filters.year],
    ([month, year]) => {
        currentDate.value = new Date(Number(year), Number(month) - 1, 1)
    },
    { immediate: true }
)*/
const logout = () => {
    router.post('/logout')
}
const handleKeydown = (event) => {
    if (event.key === 'Escape') {
        const tag = document.activeElement.tagName

        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) {
            // opcional: igual cerrar o no
        }

        if (showModal.value) {
            closeModal()
        }
    }
}
onMounted(() => {
    checkIsMobile()
    window.addEventListener('resize', checkIsMobile)
    window.addEventListener('keydown', handleKeydown)
})
onBeforeUnmount(() => {
    window.removeEventListener('resize', checkIsMobile)
    window.removeEventListener('keydown', handleKeydown)
})

const weekDaysFull = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom']

const startOfWeek = (date) => {
    const d = new Date(date)
    const day = d.getDay()
    const diff = day === 0 ? -6 : 1 - day
    d.setDate(d.getDate() + diff)
    d.setHours(0, 0, 0, 0)
    return d
}

const weekDates = computed(() => {
    const start = startOfWeek(currentDate.value)

    return Array.from({ length: 7 }, (_, index) => {
        const date = new Date(start)
        date.setDate(start.getDate() + index)

        return {
            label: weekDaysFull[index],
            date,
            key: formatDateKey(date),
            dayNumber: date.getDate(),
        }
    })
})

const hours = computed(() => {
    return Array.from({ length: 24 }, (_, i) => ({
        hour: i,
        label: `${String(i).padStart(2, '0')}:00`,
    }))
})

const minutesSinceStartOfDay = (dateValue) => {
    const date = new Date(dateValue)
    return date.getHours() * 60 + date.getMinutes()
}

const getTaskStartForDate = (task, date) => {
    if (!task?.start_at) return null

    const originalStart = new Date(task.start_at)
    const targetDate = new Date(date)

    if (!task.is_recurring) {
        if (formatDateKey(originalStart) !== formatDateKey(targetDate)) return null
        return new Date(task.start_at)
    }

    if (!occursOnDate(task, targetDate)) return null

    const result = new Date(targetDate)
    result.setHours(originalStart.getHours(), originalStart.getMinutes(), 0, 0)
    return result
}

const getTaskEndForDate = (task, date) => {
    const start = getTaskStartForDate(task, date)
    if (!start) return null

    if (!task.end_at) {
        const fallback = new Date(start)
        fallback.setMinutes(fallback.getMinutes() + 60)
        return fallback
    }

    const originalStart = new Date(task.start_at)
    const originalEnd = new Date(task.end_at)
    const durationMs = originalEnd.getTime() - originalStart.getTime()

    const end = new Date(start.getTime() + Math.max(durationMs, 30 * 60 * 1000))
    return end
}

const getTasksForWeekDay = (date) => {
    return filteredTasks.value.filter((task) => task && getTaskStartForDate(task, date))
}

const HOUR_HEIGHT = 64
const DAY_START_MINUTES = 0

const getTaskStyleForDay = (task, date) => {
    const start = getTaskStartForDate(task, date)
    const end = getTaskEndForDate(task, date)

    if (!start || !end) return {}

    const startMinutes = minutesSinceStartOfDay(start) - DAY_START_MINUTES
    const endMinutes = minutesSinceStartOfDay(end) - DAY_START_MINUTES
    const duration = Math.max(endMinutes - startMinutes, 30)

    return {
        top: `${(startMinutes / 60) * HOUR_HEIGHT}px`,
        height: `${(duration / 60) * HOUR_HEIGHT}px`,
    }
}

const goToCurrentView = (date) => {
    if (currentView.value === 'day') {
        router.get(
            calendarUrl(),
            {
                view: 'day',
                date: formatDateKey(date),
            },
            {
                preserveScroll: true,
                preserveState: false,
            }
        )

        return
    }

    if (currentView.value === 'week') {
        router.get(
            calendarUrl(),
            {
                view: 'week',
                date: formatDateKey(date),
            },
            {
                preserveScroll: true,
                preserveState: false,
            }
        )

        return
    }

    router.get(
        calendarUrl(),
        {
            view: 'month',
            month: date.getMonth() + 1,
            year: date.getFullYear(),
            date: formatDateKey(date),
        },
        {
            preserveScroll: true,
            preserveState: false,
        }
    )
}

const getStatusColor = (status) => {
    if (status === 'done') return 'green'
    if (status === 'in_progress') return 'blue'
    return 'default'
}

const getStatusDotClass = (task) => {
    const status = task?.status

    if (status === 'done') {
        return 'bg-blue-500'
    }

    if (status === 'in_progress') {
        return 'bg-yellow-400'
    }

    // vencida: si no está completada y ya pasó su end_at
    if (task?.end_at && status !== 'done') {
        const endDate = new Date(task.end_at)
        const now = new Date()

        if (endDate < now) {
            return 'bg-red-500'
        }
    }

    // creada / pendiente
    return 'bg-pink-400'
}
const openDateTimeModal = (date, hour = 9) => {
    const targetDate = parseLocalDate(date)

    const start = new Date(targetDate)
    start.setHours(hour, 0, 0, 0)

    const end = new Date(targetDate)
    end.setHours(hour + 1, 0, 0, 0)

    selectedDate.value = start
    showModal.value = true
    isEditing.value = false
    editingTaskId.value = null

    modalForm.reset()

    modalForm.project_id = props.project?.id ?? null
    modalForm.title = ''
    modalForm.description = ''
    modalForm.type = 'task'
    modalForm.status = 'pending'
    modalForm.start_at = toDateTimeLocal(start)
    modalForm.end_at = toDateTimeLocal(end)
    modalForm.is_recurring = false
    modalForm.recurrence_type = ''
    modalForm.recurrence_interval = ''
    modalForm.recurrence_start_date = ''
    modalForm.assigned_user_id = null
}
const getUserInitials = (user) => {
    if (!user?.name) return '?'

    return user.name
        .split(' ')
        .map(part => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase()
}
const selectedUserFilter = ref('all')

const filteredTasks = computed(() => {
    if (selectedUserFilter.value === 'all') {
        return props.tasks || []
    }

    if (selectedUserFilter.value === 'unassigned') {
        return (props.tasks || []).filter(task => !task.assigned_user_id)
    }

    return (props.tasks || []).filter(task => {
        return Number(task.assigned_user_id) === Number(selectedUserFilter.value)
    })
})

</script>

<template>
    <Head title="Calendario" />

    <div class="min-h-screen bg-gray-100">
        <!-- Topbar -->

        <div class="flex min-h-screen">
            <!-- Sidebar desktop -->

            <aside class="hidden w-72 border-r bg-white p-4 md:block">
                <div class="mb-6 rounded-lg border p-4">
                    <div class="text-sm text-gray-500">Resumen</div>
                    <div class="mt-2 text-2xl font-semibold">{{ tasksCount }} tareas</div>
                </div>

                <div class="mt-8 rounded-xl border bg-white p-4 shadow-sm">
                    <h3 class="mb-4 text-lg font-semibold">Leyenda</h3>

                    <div class="space-y-3 text-sm text-gray-700">
                        <div class="flex items-center gap-3">
                            <span class="inline-block h-3 w-3 rounded-full bg-pink-400"></span>
                            <span>Creada</span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="inline-block h-3 w-3 rounded-full bg-yellow-400"></span>
                            <span>En proceso</span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="inline-block h-3 w-3 rounded-full bg-red-500"></span>
                            <span>Vencida</span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="inline-block h-3 w-3 rounded-full bg-blue-500"></span>
                            <span>Completada</span>
                        </div>
                    </div>
                </div>
            </aside>
            <!-- Mobile drawer -->

            <main class="min-w-0 flex-1 p-4 md:p-6">
                <div class="flex flex-col gap-2 md:flex-row md:items-center md:gap-3">

                    <h2 class="text-2xl font-bold">Calendario</h2>
                    <div class="grid grid-cols-3 gap-1 rounded-xl bg-gray-100 p-1 sm:flex sm:flex-wrap sm:gap-2 sm:bg-transparent sm:p-0">
                        <button
                            @click="goToMonthView"
                            :class="currentView === 'month'
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700'"
                            class="rounded-lg px-3 py-2 text-sm"
                        >
                            Month
                        </button>

                        <button
                            @click="goToWeekView"
                            :class="currentView === 'week'
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700'"
                            class="rounded-lg px-3 py-2 text-sm"
                        >
                            Week
                        </button>

                        <button
                            @click="goToDayView"
                            :class="currentView === 'day'
                                ? 'bg-blue-600 text-white'
                                : 'bg-gray-100 text-gray-700'"
                            class="rounded-lg px-3 py-2 text-sm"
                        >
                            Day
                        </button>
                    </div>

                    <div class="w-full sm:w-auto">
                        <a-select
                            v-model:value="selectedUserFilter"
                            class="w-full sm:w-[220px]"
                            size="middle"
                            placeholder="Filtrar por usuario"
                        >
                            <a-select-option value="all">
                                Todos los usuarios
                            </a-select-option>

                            <a-select-option value="unassigned">
                                Sin asignar
                            </a-select-option>

                            <a-select-option
                                v-for="user in users"
                                :key="user.id"
                                :value="user.id"
                            >
                                {{ user.name }} · {{ user.email }}
                            </a-select-option>
                        </a-select>
                    </div>

                    <div class="grid grid-cols-[auto_1fr_auto] gap-2 sm:flex sm:flex-wrap sm:items-center">
                        <button
                            @click="previousPeriod"
                            class="col-span-3 rounded-lg bg-white px-3 py-2 text-center text-sm shadow sm:col-span-1 md:text-base"
                        >
                            ←
                        </button>

                        <button
                            @click="goToToday"
                            class="col-span-3 rounded-lg bg-white px-3 py-2 text-center text-sm shadow sm:col-span-1 md:text-base"
                        >
                            {{ currentDateLabel }}
                        </button>

                        <button
                            @click="nextPeriod"
                            class="col-span-3 rounded-lg bg-white px-3 py-2 text-center text-sm shadow sm:col-span-1 md:text-base"
                        >
                            →
                        </button>

                        <div class="rounded-lg bg-white px-3 py-2 shadow text-sm md:text-base">
                            <strong>
                                {{
                                    currentView === 'day'
                                        ? dayViewTitle
                                        : currentView === 'week'
                                            ? 'Semana'
                                            : calendarTitle
                                }}
                            </strong>
                        </div>

                    </div>
                </div>

                <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">

                </div>
                <template v-if="activeView === 'month'">
                    <!-- Month desktop -->
                    <div class="hidden overflow-hidden rounded-2xl border bg-white shadow sm:block">
                        <div class="grid grid-cols-7 border-b bg-gray-50">
                            <div
                                v-for="day in weekDays"
                                :key="day"
                                class="border-r px-4 py-3 text-center text-sm font-semibold text-gray-600 last:border-r-0"
                            >
                                {{ day }}
                            </div>
                        </div>

                        <div class="grid grid-cols-7">
                            <div
                                v-for="day in calendarDays"
                                :key="formatDateKey(day.date)"
                                @click="openDayModal(day.date)"
                                class="min-h-[140px] cursor-pointer border-r border-b p-2 transition hover:bg-blue-50"
                                :class="day.currentMonth ? 'bg-white' : 'bg-gray-50 text-gray-400'"
                            >
                                <div class="mb-2 flex items-center justify-between">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold"
                                        :class="isToday(day.date)
                                            ? 'bg-blue-600 text-white'
                                            : day.currentMonth
                                                ? 'text-gray-800'
                                                : 'text-gray-400'"
                                    >
                                        {{ day.dayNumber }}
                                    </span>
                                </div>

                                <div class="space-y-1">
                                    <div
                                        v-for="task in getTasksForDay(day.date)"
                                        :key="task.id"
                                        class="flex items-start justify-between gap-2 rounded-md px-2 py-1 text-xs"
                                        :class="task.type === 'activity'
                                            ? 'bg-green-100 text-green-900'
                                            : 'bg-blue-100 text-blue-900'"
                                    >
                                        <div class="flex-1 cursor-pointer" @click.stop="openEditTask(task)">
                                            <div class="flex items-center gap-2">
                                                <span
                                                    class="inline-block h-2.5 w-2.5 rounded-full"
                                                    :class="getStatusDotClass(task)"
                                                ></span>

                                                <div class="truncate font-medium">
                                                    {{ task.title }}
                                                </div>
                                            </div>

                                            <div class="truncate text-[11px] opacity-80">
                                                <span v-if="task.type === 'activity'">Actividad</span>
                                                <span v-else>
                                                    {{ formatHour(task.start_at) }}
                                                    <span v-if="task.is_recurring"> · Recurrente</span>
                                                </span>
                                            </div>

                                            <div
                                                v-if="task.assigned_user"
                                                class="mt-1 flex items-center gap-1 truncate text-[10px] opacity-80"
                                            >
                                                <span
                                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white text-[9px] font-bold text-gray-700 shadow-sm"
                                                >
                                                    {{ getUserInitials(task.assigned_user) }}
                                                </span>

                                                <span class="truncate">
                                                    {{ task.assigned_user.name }}
                                                </span>
                                            </div>
                                        </div>

                                        <button
                                            type="button"
                                            @click.stop="deleteTask(task)"
                                            class="text-xs text-red-500 hover:text-red-700"
                                        >
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Month mobile -->
                    <div class="space-y-3 sm:hidden">
                        <div
                            v-for="day in calendarDays.filter(d => d.currentMonth)"
                            :key="formatDateKey(day.date)"
                            class="rounded-xl border bg-white p-4 shadow-sm"
                            @click="openDayModal(day.date)"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <div class="font-semibold text-gray-800">
                                    {{ formatFullDate(day.date) }}
                                </div>

                                <span
                                    v-if="getTasksForDay(day.date).length"
                                    class="rounded-full bg-blue-50 px-2 py-0.5 text-xs text-blue-600"
                                >
                                    {{ getTasksForDay(day.date).length }} tareas
                                </span>
                            </div>

                            <div class="space-y-1">
                                <div
                                    v-for="task in getTasksForDay(day.date).slice(0, 3)"
                                    :key="task.id"
                                    class="truncate rounded bg-blue-50 px-2 py-1 text-xs text-blue-700"
                                    @click.stop="openEditTask(task)"
                                >
                                    {{ task.title }}
                                </div>

                                <div
                                    v-if="getTasksForDay(day.date).length > 3"
                                    class="text-xs text-gray-400"
                                >
                                    +{{ getTasksForDay(day.date).length - 3 }} más
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <div v-else-if="activeView === 'week'" class="overflow-hidden rounded-2xl border bg-white shadow">
                    <div
                        class="grid border-b bg-gray-50"
                        :style="{ gridTemplateColumns: `80px repeat(7, minmax(0, 1fr)) ${SCROLLBAR_WIDTH}px` }"
                    >
                        <div class="border-r px-2 py-3"></div>

                        <div
                            v-for="day in weekDates"
                            :key="day.key"
                            class="border-r px-2 py-3 text-center"
                        >
                            <div class="text-sm font-semibold text-gray-600">{{ day.label }}</div>
                            <div
                                class="mx-auto mt-1 flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold"
                                :class="isToday(day.date) ? 'bg-blue-600 text-white' : 'text-gray-800'"
                            >
                                {{ day.dayNumber }}
                            </div>
                        </div>

                        <div class="bg-gray-50"></div>
                    </div>

                    <div class="relative overflow-y-auto overflow-x-hidden [scrollbar-gutter:stable]" style="height: 75vh;">
                        <div
                            class="grid"
                            :style="{ gridTemplateColumns: '80px repeat(7, minmax(0, 1fr))' }"
                        >
                            <div class="relative">
                                <div
                                    v-for="hour in hours"
                                    :key="hour.hour"
                                    class="h-16 border-b border-r px-2 py-1 text-right text-xs text-gray-500"
                                >
                                    {{ hour.label }}
                                </div>
                            </div>

                            <div
                                v-for="day in weekDates"
                                :key="day.key"
                                class="relative border-r last:border-r-0"
                                :style="{ height: `${24 * HOUR_HEIGHT}px` }"
                            >
                                <div
                                    v-for="hour in hours"
                                    :key="`${day.key}-${hour.hour}`"
                                    class="h-16 border-b hover:bg-blue-50/40"
                                    @click="openDateTimeModal(day.date, hour.hour)"
                                ></div>

                                <div
                                    v-for="task in getTasksForWeekDay(day.date)"
                                    :key="`${day.key}-${task.id}`"
                                    class="absolute left-1 right-1 z-10 cursor-pointer overflow-hidden rounded-lg border px-2 py-1 text-xs shadow"
                                    :class="task.type === 'activity'
                                        ? 'border-green-300 bg-green-100 text-green-900'
                                        : 'border-blue-300 bg-blue-100 text-blue-900'"
                                    :style="getTaskStyleForDay(task, day.date)"
                                    @click.stop="openEditTask(task)"
                                >
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="inline-block h-2.5 w-2.5 rounded-full"
                                            :class="getStatusDotClass(task)"
                                        ></span>

                                        <div class="truncate font-semibold">{{ task.title }}</div>
                                    </div>

                                    <div class="truncate text-[11px] opacity-80">
                                        {{ formatHour(getTaskStartForDate(task, day.date)) }}
                                        -
                                        {{ formatHour(getTaskEndForDate(task, day.date)) }}
                                    </div>

                                    <div
                                        v-if="task.assigned_user"
                                        class="mt-1 flex items-center gap-1 truncate text-[10px] opacity-80"
                                    >
                                        <span
                                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white text-[9px] font-bold text-gray-700 shadow-sm"
                                        >
                                            {{ getUserInitials(task.assigned_user) }}
                                        </span>

                                        <span class="truncate">
                                            {{ task.assigned_user.name }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else-if="activeView === 'day'" class="overflow-hidden rounded-2xl border bg-white shadow">
                    <div class="border-b bg-gray-50 px-4 py-3">
                        <div class="text-sm font-semibold text-gray-600">Day View</div>
                        <div class="mt-1 text-lg font-bold capitalize">
                            {{ dayViewTitle }}
                        </div>
                    </div>

                    <div
                        class="relative overflow-y-auto overflow-x-hidden [scrollbar-gutter:stable]"
                        style="height: 75vh;"
                    >
                        <div
                            class="grid"
                            :style="{ gridTemplateColumns: '80px minmax(0, 1fr)' }"
                        >
                            <div class="relative">
                                <div
                                    v-for="hour in hours"
                                    :key="hour.hour"
                                    class="h-16 border-b border-r px-2 py-1 text-right text-xs text-gray-500"
                                >
                                    {{ hour.label }}
                                </div>
                            </div>

                            <div
                                class="relative"
                                :style="{ height: `${24 * HOUR_HEIGHT}px` }"
                            >
                                <div
                                    v-for="hour in hours"
                                    :key="`day-slot-${hour.hour}`"
                                    class="h-16 border-b hover:bg-blue-50/40"
                                    @click="openDateTimeModal(currentDate, hour.hour)"
                                ></div>

                                <div
                                    v-for="task in getTasksForCurrentDay"
                                    :key="`day-${task.id}`"
                                    class="absolute left-2 right-2 z-10 cursor-pointer overflow-hidden rounded-lg border px-3 py-2 text-xs shadow"
                                    :class="task.type === 'activity'
                                        ? 'border-green-300 bg-green-100 text-green-900'
                                        : 'border-blue-300 bg-blue-100 text-blue-900'"
                                    :style="getTaskStyleForDay(task, currentDate)"
                                    @click.stop="openEditTask(task)"
                                >
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="inline-block h-2.5 w-2.5 rounded-full"
                                            :class="getStatusDotClass(task)"
                                        ></span>

                                        <div class="truncate font-semibold">{{ task.title }}</div>
                                    </div>

                                    <div class="truncate text-[11px] opacity-80">
                                        {{ formatHour(getTaskStartForDate(task, currentDate)) }}
                                        -
                                        {{ formatHour(getTaskEndForDate(task, currentDate)) }}
                                        <span v-if="task.is_recurring"> · Recurrente</span>
                                    </div>

                                    <div
                                        v-if="task.assigned_user"
                                        class="mt-1 flex items-center gap-1 truncate text-[10px] opacity-80"
                                    >
                                        <span
                                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-white text-[9px] font-bold text-gray-700 shadow-sm"
                                        >
                                            {{ getUserInitials(task.assigned_user) }}
                                        </span>

                                        <span class="truncate">
                                            {{ task.assigned_user.name }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <a-modal
            :open="showModal"
            :title="isEditing ? 'Editar tarea' : 'Nueva tarea'"
            :footer="null"
            @cancel="closeModal"
            width="720px"
        >
            <a-form layout="vertical">
                <a-row :gutter="16">
                    <a-col :span="24">
                        <a-form-item label="Título">
                            <a-input
                                v-model:value="modalForm.title"
                                placeholder="Ej. Reunión con cliente"
                            />
                            <div v-if="modalForm.errors.title" class="mt-1 text-sm text-red-600">
                                {{ modalForm.errors.title }}
                            </div>
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item label="Tipo">
                            <a-select v-model:value="modalForm.type">
                                <a-select-option value="task">Tarea</a-select-option>
                                <a-select-option value="activity">Actividad</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item label="Estado">
                            <a-select v-model:value="modalForm.status">
                                <a-select-option value="pending">Pendiente</a-select-option>
                                <a-select-option value="in_progress">En progreso</a-select-option>
                                <a-select-option value="done">Completada</a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col :span="12">
                        <a-form-item label="Inicio">
                            <a-input
                                v-model:value="modalForm.start_at"
                                type="datetime-local"
                            />
                        </a-form-item>
                    </a-col>

                    <a-col v-if="isModalTask" :span="12">
                        <a-form-item label="Fin">
                            <a-input
                                v-model:value="modalForm.end_at"
                                type="datetime-local"
                            />
                        </a-form-item>
                    </a-col>

                    <a-col :span="24">
                        <a-form-item label="Asignar a">
                            <a-select
                                v-model:value="modalForm.assigned_user_id"
                                allow-clear
                                placeholder="Sin asignar"
                            >
                                <a-select-option
                                    v-for="user in users"
                                    :key="user.id"
                                    :value="user.id"
                                >
                                    {{ user.name }} - {{ user.email }}
                                </a-select-option>
                            </a-select>
                        </a-form-item>
                    </a-col>

                    <a-col v-if="isModalTask" :span="24">
                        <a-form-item>
                            <a-checkbox v-model:checked="modalForm.is_recurring">
                                Esta tarea se repite
                            </a-checkbox>
                        </a-form-item>
                    </a-col>

                    <template v-if="showModalRecurrenceFields">
                        <a-col :span="8">
                            <a-form-item label="Frecuencia">
                                <a-select v-model:value="modalForm.recurrence_type">
                                    <a-select-option value="daily">Diaria</a-select-option>
                                    <a-select-option value="weekly">Semanal</a-select-option>
                                    <a-select-option value="monthly">Mensual</a-select-option>
                                    <a-select-option value="yearly">Anual</a-select-option>
                                </a-select>
                            </a-form-item>
                        </a-col>

                        <a-col :span="8">
                            <a-form-item label="Cada cuánto">
                                <a-input-number
                                    v-model:value="modalForm.recurrence_interval"
                                    :min="1"
                                    style="width: 100%;"
                                />
                            </a-form-item>
                        </a-col>

                        <a-col :span="8">
                            <a-form-item label="Desde">
                                <a-input
                                    v-model:value="modalForm.recurrence_start_date"
                                    type="date"
                                />
                            </a-form-item>
                        </a-col>
                    </template>

                    <a-col :span="24">
                        <a-form-item label="Descripción">
                            <a-textarea
                                v-model:value="modalForm.description"
                                :rows="4"
                                placeholder="Detalles de la tarea"
                            />
                        </a-form-item>
                    </a-col>
                </a-row>

                <div class="flex justify-end gap-3 pt-2">
                    <a-button @click="closeModal">Cancelar</a-button>
                    <a-button
                        type="primary"
                        :loading="modalForm.processing"
                        @click="submitModalTask"
                    >
                        Guardar
                    </a-button>
                </div>
            </a-form>
        </a-modal>
    </div>
</template>
