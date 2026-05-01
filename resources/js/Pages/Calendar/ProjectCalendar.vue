<script setup>
import CalendarPage from '@/Components/calendar/CalendarPage.vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ref } from 'vue'

const isMobileMenuOpen = ref(false)

const props = defineProps({
  project: Object,
  tasks: {
    type: Array,
    default: () => [],
  },
  users: {
    type: Array,
    default: () => [],
  },
  filters: Object,
})
</script>

<template>
  <AppLayout
    :title="project.name"
  @toggle-menu="isMobileMenuOpen = true"
    >
    <div class="p-4">
      <CalendarPage
            :tasks="tasks"
            :project="project"
            :users="users"
            :filters="filters"
            :mobile-menu-open="isMobileMenuOpen"
            @close-mobile-menu="isMobileMenuOpen = false"
        />
    </div>
  </AppLayout>
</template>
