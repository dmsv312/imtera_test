<template>
  <div class="tasks">
    <div class="tasks__header">
      <div>
        <h1 class="tasks__title">Задачи</h1>
        <p class="tasks__subtitle">Управление списком задач и быстрые правки прямо в таблице.</p>
      </div>
      <base-button type="button" @click="openCreateModal">Создать задачу</base-button>
    </div>

    <base-card>
      <div v-if="loading" class="tasks__state">Загружаем задачи…</div>
      <div v-else-if="error" class="tasks__state tasks__state--error">{{ error }}</div>
      <div v-else>
        <div v-if="!tasks.length" class="tasks__state">Пока нет задач</div>
        <div v-else class="tasks__table-wrapper">
          <table class="tasks__table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Название</th>
                <th>Статус</th>
                <th>Дедлайн</th>
                <th>Исполнитель</th>
                <th>Вложение</th>
                <th class="tasks__actions-col">Действия</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="task in tasks" :key="task.id">
                <td>{{ task.id }}</td>
                <td>
                  <template v-if="isEditing(task.id)">
                    <input v-model="editForm.title" type="text" class="tasks__input" />
                  </template>
                  <template v-else>
                    {{ task.title }}
                  </template>
                </td>
                <td>
                  <template v-if="isEditing(task.id)">
                    <select v-model="editForm.status" class="tasks__input">
                      <option value="planned">planned</option>
                      <option value="in_progress">in_progress</option>
                      <option value="done">done</option>
                    </select>
                  </template>
                  <template v-else>
                    {{ task.status }}
                  </template>
                </td>
                <td>
                  <template v-if="isEditing(task.id)">
                    <input v-model="editForm.due_date" type="date" class="tasks__input" />
                  </template>
                  <template v-else>
                    {{ task.due_date || '—' }}
                  </template>
                </td>
                <td>
                  <template v-if="isEditing(task.id)">
                    <input v-model.number="editForm.executor_id" type="number" class="tasks__input" />
                  </template>
                  <template v-else>
                    <span v-if="task.executor">{{ task.executor.name }} ({{ task.executor.email }})</span>
                    <span v-else>—</span>
                  </template>
                </td>
                <td>
                  <a v-if="task.attachment_url" :href="task.attachment_url" target="_blank" rel="noopener" class="tasks__link">Файл</a>
                  <span v-else>—</span>
                </td>
                <td class="tasks__actions-col">
                  <div class="tasks__actions">
                    <template v-if="isEditing(task.id)">
                      <base-button type="button" variant="primary" @click="saveEdit(task.id)">
                        Сохранить
                      </base-button>
                      <base-button type="button" variant="secondary" @click="cancelEdit">
                        Отмена
                      </base-button>
                    </template>
                    <template v-else>
                      <base-button type="button" variant="secondary" @click="startEdit(task)">
                        Редактировать
                      </base-button>
                      <base-button type="button" variant="secondary" @click="removeTask(task.id)">
                        Удалить
                      </base-button>
                    </template>
                  </div>
                  <p v-if="rowErrors[task.id]" class="tasks__error">{{ rowErrors[task.id] }}</p>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="meta" class="tasks__pagination">
          <button :disabled="meta.current_page === 1" @click="goToPage(meta.current_page - 1)">Предыдущая</button>
          <span>Страница {{ meta.current_page }} из {{ meta.last_page }}</span>
          <button :disabled="meta.current_page === meta.last_page" @click="goToPage(meta.current_page + 1)">Следующая</button>
        </div>
      </div>
    </base-card>

    <div v-if="showCreate" class="tasks__modal-backdrop">
      <div class="tasks__modal">
        <h3>Создать задачу</h3>
        <form @submit.prevent="createTask" class="tasks__form">
          <label class="tasks__label">
            Название*
            <input v-model="createForm.title" type="text" class="tasks__input" />
            <span v-if="createErrors.title" class="tasks__error">{{ createErrors.title }}</span>
          </label>

          <label class="tasks__label">
            Описание
            <textarea v-model="createForm.description" class="tasks__input"></textarea>
            <span v-if="createErrors.description" class="tasks__error">{{ createErrors.description }}</span>
          </label>

          <label class="tasks__label">
            Статус
            <select v-model="createForm.status" class="tasks__input">
              <option value="planned">planned</option>
              <option value="in_progress">in_progress</option>
              <option value="done">done</option>
            </select>
            <span v-if="createErrors.status" class="tasks__error">{{ createErrors.status }}</span>
          </label>

          <label class="tasks__label">
            Дедлайн
            <input v-model="createForm.due_date" type="date" class="tasks__input" />
            <span v-if="createErrors.due_date" class="tasks__error">{{ createErrors.due_date }}</span>
          </label>

          <label class="tasks__label">
            Исполнитель (ID)
            <input v-model.number="createForm.executor_id" type="number" class="tasks__input" />
            <span v-if="createErrors.executor_id" class="tasks__error">{{ createErrors.executor_id }}</span>
          </label>

          <label class="tasks__label">
            Вложение
            <input ref="attachmentInput" type="file" class="tasks__input" @change="handleFileChange" />
            <span v-if="createErrors.attachment" class="tasks__error">{{ createErrors.attachment }}</span>
          </label>

          <div v-if="createErrors.general" class="tasks__error">{{ createErrors.general }}</div>

          <div class="tasks__modal-actions">
            <base-button type="submit" :disabled="createLoading">{{ createLoading ? 'Сохраняем…' : 'Создать' }}</base-button>
            <base-button type="button" variant="secondary" @click="closeCreateModal">Отмена</base-button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseCard from '../components/base/BaseCard.vue';
import api from '../api/http';

const tasks = ref([]);
const meta = ref(null);
const loading = ref(false);
const error = ref('');
const rowErrors = reactive({});

const editingId = ref(null);
const editForm = reactive({
  title: '',
  status: 'planned',
  due_date: '',
  executor_id: null
});

const showCreate = ref(false);
const createForm = reactive({
  title: '',
  description: '',
  status: 'planned',
  due_date: '',
  executor_id: null,
  attachment: null
});
const createErrors = reactive({});
const createLoading = ref(false);
const attachmentInput = ref(null);

onMounted(() => {
  loadTasks();
});

function resetCreateForm() {
  createForm.title = '';
  createForm.description = '';
  createForm.status = 'planned';
  createForm.due_date = '';
  createForm.executor_id = null;
  createForm.attachment = null;
  if (attachmentInput.value) {
    attachmentInput.value.value = '';
  }
  Object.keys(createErrors).forEach((key) => delete createErrors[key]);
}

async function loadTasks(page = 1) {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await api.get('/tasks', { params: { page } });
    tasks.value = data.data;
    meta.value = data.meta;
  } catch (err) {
    error.value = err.response?.data?.message || 'Не удалось загрузить задачи';
  } finally {
    loading.value = false;
  }
}

function isEditing(id) {
  return editingId.value === id;
}

function startEdit(task) {
  editingId.value = task.id;
  editForm.title = task.title;
  editForm.status = task.status;
  editForm.due_date = task.due_date || '';
  editForm.executor_id = task.executor_id;
  rowErrors[task.id] = '';
}

function cancelEdit() {
  editingId.value = null;
}

async function saveEdit(id) {
  rowErrors[id] = '';
  try {
    const payload = {
      title: editForm.title,
      status: editForm.status,
      due_date: editForm.due_date || null,
      executor_id: editForm.executor_id ?? null
    };
    const { data } = await api.put(`/tasks/${id}`, payload);
    const updated = data.data;
    tasks.value = tasks.value.map((task) => (task.id === id ? updated : task));
    editingId.value = null;
  } catch (err) {
    if (err.response?.status === 422) {
      const firstError = Object.values(err.response.data.errors || {})[0];
      rowErrors[id] = Array.isArray(firstError) ? firstError[0] : firstError;
    } else if (err.response?.status === 403) {
      rowErrors[id] = 'Нет прав на изменение задачи';
    } else {
      rowErrors[id] = 'Не удалось сохранить изменения';
    }
  }
}

async function removeTask(id) {
  if (!confirm('Удалить задачу?')) return;
  rowErrors[id] = '';
  try {
    await api.delete(`/tasks/${id}`);
    tasks.value = tasks.value.filter((task) => task.id !== id);
  } catch (err) {
    if (err.response?.status === 403) {
      rowErrors[id] = 'Нет прав на удаление задачи';
    } else {
      rowErrors[id] = err.response?.data?.message || 'Не удалось удалить задачу';
    }
  }
}

function openCreateModal() {
  resetCreateForm();
  showCreate.value = true;
}

function closeCreateModal() {
  showCreate.value = false;
}

function handleFileChange(event) {
  createForm.attachment = event.target.files?.[0] || null;
}

async function createTask() {
  createLoading.value = true;
  Object.keys(createErrors).forEach((key) => delete createErrors[key]);

  try {
    const formData = new FormData();
    formData.append('title', createForm.title || '');
    formData.append('description', createForm.description || '');
    formData.append('status', createForm.status || 'planned');
    if (createForm.due_date) {
      formData.append('due_date', createForm.due_date);
    }
    if (createForm.executor_id !== null && createForm.executor_id !== undefined && createForm.executor_id !== '') {
      formData.append('executor_id', createForm.executor_id);
    }
    if (createForm.attachment) {
      formData.append('attachment', createForm.attachment);
    }

    const { data } = await api.post('/tasks', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });
    tasks.value = [data.data, ...tasks.value];
    showCreate.value = false;
  } catch (err) {
    if (err.response?.status === 422) {
      Object.entries(err.response.data.errors || {}).forEach(([key, messages]) => {
        createErrors[key] = Array.isArray(messages) ? messages[0] : messages;
      });
    } else if (err.response?.status === 403) {
      createErrors.general = 'Нет доступа для создания задачи';
    } else {
      createErrors.general = 'Не удалось создать задачу';
    }
  } finally {
    createLoading.value = false;
  }
}

function goToPage(page) {
  if (!meta.value) return;
  const pageNumber = Math.min(Math.max(page, 1), meta.value.last_page);
  loadTasks(pageNumber);
}
</script>

<style scoped>
.tasks__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 16px;
}

.tasks__title {
  margin: 0;
  font-size: 24px;
  color: #111827;
}

.tasks__subtitle {
  margin: 4px 0 0;
  color: #6b7280;
}

.tasks__table-wrapper {
  overflow-x: auto;
}

.tasks__table {
  width: 100%;
  border-collapse: collapse;
}

.tasks__table th,
.tasks__table td {
  padding: 10px 12px;
  border-bottom: 1px solid #e5e7eb;
  text-align: left;
  vertical-align: top;
}

.tasks__table th {
  background: #f9fafb;
  font-weight: 600;
  color: #374151;
}

.tasks__actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.tasks__actions-col {
  min-width: 220px;
}

.tasks__input {
  width: 100%;
  padding: 8px 10px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
  box-sizing: border-box;
}

.tasks__link {
  color: #2563eb;
}

.tasks__pagination {
  margin-top: 12px;
  display: flex;
  align-items: center;
  gap: 12px;
}

.tasks__state {
  padding: 12px;
  color: #6b7280;
}

.tasks__state--error {
  color: #b91c1c;
}

.tasks__modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.tasks__modal {
  background: #fff;
  border-radius: 12px;
  padding: 20px;
  width: 100%;
  max-width: 520px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.12);
}

.tasks__form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.tasks__label {
  display: flex;
  flex-direction: column;
  gap: 6px;
  color: #374151;
  font-size: 14px;
}

.tasks__modal-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}

.tasks__error {
  color: #b91c1c;
  font-size: 13px;
  margin-top: 4px;
}
</style>
