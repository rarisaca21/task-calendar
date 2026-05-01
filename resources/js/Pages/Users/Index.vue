<script setup>
import { ref } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import {
  Button,
  Card,
  Form,
  Input,
  Modal,
  Popconfirm,
  Table,
  message,
} from 'ant-design-vue'

const props = defineProps({
  users: {
    type: Array,
    default: () => [],
  },
})

const page = usePage()
const currentUser = page.props.auth?.user

const modalOpen = ref(false)
const editingUser = ref(null)

const form = useForm({
  name: '',
  email: '',
  password: '',
  role: 'user',
})

const columns = [
  {
    title: 'Nombre',
    dataIndex: 'name',
    key: 'name',
  },
  {
    title: 'Email',
    dataIndex: 'email',
    key: 'email',
  },
  {
    title: 'Acciones',
    key: 'actions',
  },
  {
    title: 'Rol',
    dataIndex: 'role',
    key: 'role',
    },
]

const openCreateModal = () => {
  editingUser.value = null

  form.reset()
  form.clearErrors()

  form.name = ''
  form.email = ''
  form.password = ''

  modalOpen.value = true
}

const openEditModal = (user) => {
    editingUser.value = user

    form.clearErrors()

    form.name = user.name
    form.email = user.email
    form.password = ''
    form.role = user.role || 'user'
    modalOpen.value = true
}

const closeModal = () => {
  modalOpen.value = false
  editingUser.value = null
  form.clearErrors()
}

const saveUser = () => {
  if (editingUser.value) {
    form.put(route('users.update', editingUser.value.id), {
      preserveScroll: true,
      onSuccess: () => {
        message.success('Usuario actualizado')
        closeModal()
      },
      onError: () => {
        message.error('Revisa los datos del formulario')
      },
    })

    return
  }

  form.post(route('users.store'), {
    preserveScroll: true,
    onSuccess: () => {
      message.success('Usuario creado')
      closeModal()
    },
    onError: () => {
      message.error('Revisa los datos del formulario')
    },
  })
}

const deleteUser = (user) => {
  router.delete(route('users.destroy', user.id), {
    preserveScroll: true,
    onSuccess: () => {
      message.success('Usuario eliminado')
    },
    onError: () => {
      message.error('No se pudo eliminar el usuario')
    },
  })
}


</script>

<template>
  <AppLayout title="Usuarios">
    <div class="px-4 py-6 sm:px-6 lg:px-8">
      <div class="mx-auto max-w-7xl">
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 class="text-3xl font-bold text-gray-900">Usuarios</h1>
            <p class="mt-1 text-sm text-gray-500">
              Administra los usuarios disponibles para asignar a proyectos y tareas.
            </p>
          </div>

          <Button type="primary" size="large" @click="openCreateModal">
            Nuevo usuario
          </Button>
        </div>

        <Card>
          <Table
            :columns="columns"
            :data-source="users"
            :row-key="record => record.id"
            :pagination="{ pageSize: 10 }"
          >
            <template #bodyCell="{ column, record }">
                <template v-if="column.key === 'role'">
                <a-tag :color="record.role === 'admin' ? 'blue' : 'default'">
                    {{ record.role }}
                </a-tag>
                </template>
              <template v-if="column.key === 'actions'">
                <div class="flex gap-2">
                  <Button @click="openEditModal(record)">
                    Editar
                  </Button>

                  <Popconfirm
                    title="¿Eliminar este usuario?"
                    ok-text="Sí, eliminar"
                    cancel-text="Cancelar"
                    :disabled="record.id === currentUser?.id"
                    @confirm="deleteUser(record)"
                  >
                    <Button danger :disabled="record.id === currentUser?.id">
                      Eliminar
                    </Button>
                  </Popconfirm>
                </div>
              </template>
            </template>
          </Table>
        </Card>

        <Modal
          v-model:open="modalOpen"
          :title="editingUser ? 'Editar usuario' : 'Nuevo usuario'"
          ok-text="Guardar"
          cancel-text="Cancelar"
          :confirm-loading="form.processing"
          @ok="saveUser"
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
                placeholder="Nombre del usuario"
              />
            </Form.Item>

            <Form.Item
              label="Email"
              :validate-status="form.errors.email ? 'error' : ''"
              :help="form.errors.email"
            >
              <Input
                v-model:value="form.email"
                placeholder="correo@empresa.com"
              />
            </Form.Item>

            <Form.Item
              :label="editingUser ? 'Nueva contraseña opcional' : 'Contraseña'"
              :validate-status="form.errors.password ? 'error' : ''"
              :help="form.errors.password"
            >
              <Input.Password
                v-model:value="form.password"
                :placeholder="editingUser ? 'Dejar vacío para no cambiar' : 'Mínimo 8 caracteres'"
              />
            </Form.Item>

            <Form.Item
            label="Rol"
            :validate-status="form.errors.role ? 'error' : ''"
            :help="form.errors.role"
            >
            <a-select v-model:value="form.role">
                <a-select-option value="admin">Admin</a-select-option>
                <a-select-option value="user">User</a-select-option>
            </a-select>
            </Form.Item>
          </Form>
        </Modal>
      </div>
    </div>
  </AppLayout>
</template>
