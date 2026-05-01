<script setup>
import { ref, computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Button } from 'ant-design-vue'

const props = defineProps({
  title: {
    type: String,
    default: '',
  },
})

const page = usePage()

const user = computed(() => page.props.auth?.user ?? null)
const isAdmin = computed(() => user.value?.role === 'admin')
const authUser = computed(() => page.props.auth?.user)

const mobileMenuOpen = ref(false)

const logout = () => {
  router.post(route('logout'))
}

const closeMobileMenu = () => {
  mobileMenuOpen.value = false
}
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <header class="sticky top-0 z-50 border-b bg-white">
      <div class="mx-auto flex h-14 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <!-- Izquierda -->
        <div class="flex items-center gap-3">
          <button
            type="button"
            class="rounded-lg border bg-white px-3 py-1.5 text-sm md:hidden"
            @click="mobileMenuOpen = true"
          >
            ☰
          </button>
          <Link
            :href="route('projects.index')"
            class="hidden text-lg font-bold text-gray-900 md:block"
          >
            Task Calendar
          </Link>

          <nav class="hidden items-center gap-4 md:flex">
            <Link
                :href="route('projects.index')"
                :class="[
                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                route().current('projects.*')
                    ? 'bg-blue-50 text-blue-600'
                    : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'
                ]"
            >
                📁 Proyectos
            </Link>

            <Link
                v-if="isAdmin"
                :href="route('users.index')"
                :class="[
                'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                route().current('users.*')
                    ? 'bg-blue-50 text-blue-600'
                    : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900'
                ]"
            >
                👤 Usuarios
            </Link>
          </nav>
        </div>

        <!-- Centro -->
        <div class="min-w-0 flex-1 px-3 text-center md:flex-none">
          <span class="block truncate text-sm font-semibold text-gray-800 md:text-base">
            {{ title || 'Task Calendar' }}
          </span>
        </div>

        <!-- Derecha -->
        <div class="flex items-center gap-3">
            <span class="hidden text-sm text-gray-500 sm:block">
                {{ user?.name || 'Usuario' }}
                <span class="ml-1 text-xs text-gray-400">
                    ({{ user?.role || 'user' }})
                </span>
            </span>

          <Button danger size="small" @click="logout">
            Logout
          </Button>
        </div>
      </div>
    </header>

    <a-drawer
      v-model:open="mobileMenuOpen"
      title="Menú"
      placement="left"
      width="280"
    >
      <div class="space-y-3">
        <Link
          :href="route('projects.index')"
          class="block rounded-lg bg-gray-100 px-4 py-3 text-gray-700"
          @click="closeMobileMenu"
        >
          📁 Proyectos
        </Link>

        <Link
          :href="route('users.index')"
          class="block rounded-lg bg-gray-100 px-4 py-3 text-gray-700"
          @click="closeMobileMenu"
        >
          👤 Usuarios
        </Link>

        <button
          type="button"
          class="block w-full rounded-lg bg-red-50 px-4 py-3 text-left text-red-600"
          @click="logout"
        >
          Logout
        </button>
      </div>
    </a-drawer>

    <main>
      <slot />
    </main>
  </div>
</template>
