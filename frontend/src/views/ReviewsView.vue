<template>
  <div class="reviews">
    <div v-if="needsSettings" class="reviews__empty">
      <h3 class="reviews__empty-title">Сначала подключите Яндекс.Карты</h3>
      <p class="reviews__empty-text">
        {{ summaryError || 'Укажите ссылку на страницу компании на Яндекс.Картах в настройках интеграции.' }}
      </p>
      <base-button type="button" @click="goToSettings">
        Перейти в настройки
      </base-button>
    </div>
                
    <div v-else>
      <div class="reviews__header-row">
        <div class="reviews__badge">
          <span class="reviews__badge-icon" aria-hidden="true">
            <svg width="13" height="16" viewBox="0 0 13 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6.0209 0C2.69556 0 0 2.69556 0 6.0209C0 7.68297 0.673438 9.1879 1.76262 10.2774C2.8521 11.3675 5.41881 12.9449 5.56934 14.6007C5.5919 14.849 5.77164 15.0523 6.0209 15.0523C6.27017 15.0523 6.4499 14.849 6.47247 14.6007C6.62299 12.9449 9.1897 11.3675 10.2792 10.2774C11.3684 9.1879 12.0418 7.68297 12.0418 6.0209C12.0418 2.69556 9.34625 0 6.0209 0Z" fill="#FF4433"/>
            <path d="M6.10732 8.21463C7.27116 8.21463 8.21461 7.27115 8.21461 6.10732C8.21461 4.94348 7.27116 4 6.10732 4C4.94349 4 4 4.94348 4 6.10732C4 7.27115 4.94349 8.21463 6.10732 8.21463Z" fill="white"/>
            </svg>
          </span>
          <span class="reviews__badge-label">Яндекс Карты</span>
        </div>
      </div>

      <div class="reviews__layout">
        <div class="reviews__column-main">
          <base-card class="reviews__list-card">
            <div v-if="loadingReviews" class="reviews__loading">
              Загружаем отзывы…
            </div>

            <div v-else-if="reviewsError" class="reviews__error">
              {{ reviewsError }}
            </div>

            <div
              v-else-if="!allReviews.length"
              class="reviews__empty reviews__empty--inline"
            >
              Отзывы не найдены
            </div>

            <ul v-else class="reviews__list">
              <li
                v-for="(review, index) in allReviews"
                :key="index"
                class="reviews__item"
              >
                <div class="reviews__item-inner">
                  <div class="reviews__item-header">
                    <div class="reviews__item-meta-block">
                      <p class="reviews__item-meta">
                        {{ formatDate(review.date) }}
                        <span
                          v-if="review.branch"
                          class="reviews__item-branch"
                        >
                          {{ review.branch }}
                        </span>
                      </p>
                      <p class="reviews__item-author">
                        {{ review.author || 'Анонимный пользователь' }}
                      </p>
                      <p v-if="review.phone" class="reviews__item-phone">
                        {{ review.phone }}
                      </p>
                    </div>

                    <div v-if="review.rating" class="reviews__stars">
                      <div class="reviews__stars-row">
                        <img
                          v-for="star in 5"
                          :key="star"
                          :src="starIconUrl"
                          alt=""
                          class="reviews__star-icon"
                          :class="{
                            'reviews__star-icon--inactive': star > Math.floor(review.rating)
                          }"
                        />
                      </div>
                    </div>
                  </div>

                  <div class="reviews__item-body">
                    <p class="reviews__item-text">
                      {{ review.text || 'Клиент не оставил текстового комментария.' }}
                    </p>
                  </div>
                </div>
              </li>
            </ul>
          </base-card>
        </div>

        <aside class="reviews__column-side">
          <base-card class="reviews__rating-card">
            <div class="reviews__rating-card-inner">
            <div class="reviews__rating-main">
              <span class="reviews__rating-number">
                {{ formattedRating }}
              </span>
              <div class="reviews__rating-stars">
                <span
                  v-for="star in 5"
                  :key="star"
                  class="reviews__rating-star"
                >
                  <svg
                    v-if="star <= filledStars"
                    class="reviews__rating-star-icon"
                    width="23"
                    height="22"
                    viewBox="0 0 23 22"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true"
                  >
                    <path
                      d="M14.5342 6.78711L14.6768 7.02441L14.9473 7.08691L21.2198 8.53906L16.9991 13.4023L16.8174 13.6113L16.8409 13.8877L17.3975 20.3027L11.4698 17.791L11.2139 17.6826L10.9581 17.791L5.02936 20.3027L5.58698 13.8877L5.61041 13.6113L5.42877 13.4023L1.20709 8.53906L7.48053 7.08691L7.75104 7.02441L7.89362 6.78711L11.2139 1.27051L14.5342 6.78711Z"
                      fill="#FBBC04"
                      stroke="#FBBC04"
                      stroke-width="1.31012"
                    />
                  </svg>

                  <svg
                    v-else
                    class="reviews__rating-star-icon reviews__rating-star-icon--empty"
                    width="23"
                    height="22"
                    viewBox="0 0 23 22"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                    aria-hidden="true"
                  >
                    <path
                      d="M14.8809 6.57812L14.9356 6.66895L15.0391 6.69238L21.9669 8.29688L17.3047 13.668L17.2354 13.748L17.2452 13.8535L17.8594 20.9375L11.3116 18.1641L11.2139 18.123L11.1163 18.1641L4.56744 20.9375L5.18365 13.8535L5.19244 13.748L5.12311 13.668L0.460022 8.29688L7.38971 6.69238L7.49225 6.66895L7.54694 6.57812L11.2139 0.483398L14.8809 6.57812Z"
                      stroke="#6C757D"
                      stroke-width="0.5"
                    />
                  </svg>
                </span>
              </div>
            </div>

            <div class="reviews__rating-divider"></div>

              <p class="reviews__rating-count">
                Всего отзывов: {{ formattedRatingsCount }}
              </p>

              <p
                v-if="summaryError"
                class="reviews__error reviews__error--compact"
              >
                {{ summaryError }}
              </p>
            </div>
          </base-card>
        </aside>
      </div>
    </div>

  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import BaseButton from '../components/base/BaseButton.vue';
import BaseCard from '../components/base/BaseCard.vue';
import api from '../api/http';

const router = useRouter();

const summary = ref(null);
const allReviews = ref([]);

const loadingSummary = ref(true);
const loadingReviews = ref(true);

const summaryError = ref('');
const reviewsError = ref('');
const needsSettings = ref(false);

const limit = 10;

const starIconUrl =
  'https://www.figma.com/api/mcp/asset/ea7adbf1-fb5b-4489-b127-c226c1739394';

const formattedRating = computed(() => {
  const value = summary.value?.rating;
  if (typeof value !== 'number') {
    return '—';
  }

  return value.toFixed(1);
});

const filledStars = computed(() => {
  const value = summary.value?.rating;
  return typeof value === 'number' ? Math.floor(value) : 0;
});

const formattedRatingsCount = computed(() => {
  const value = summary.value?.ratings_count;
  if (typeof value !== 'number') {
    return '—';
  }

  return value.toLocaleString('ru-RU');
});

onMounted(reload);

async function reload() {
  await loadSummary();

  if (!needsSettings.value && !summaryError.value) {
    await loadReviews();
  } else {
    allReviews.value = [];
    loadingReviews.value = false;
  }
}

async function loadSummary() {
  loadingSummary.value = true;
  summaryError.value = '';
  needsSettings.value = false;
  summary.value = null;

  try {
    const { data } = await api.get('/summary');
    summary.value = data?.data ?? data;
  } catch (err) {
    const status = err.response?.status;

    if (status === 422) {
      needsSettings.value = true;
      summaryError.value =
        err.response?.data?.message || 'Сначала укажите ссылку на Яндекс.Карты.';
    } else {
      summaryError.value =
        err.response?.data?.message || 'Не удалось загрузить рейтинг.';
    }
  } finally {
    loadingSummary.value = false;
  }
}

async function loadReviews() {
  loadingReviews.value = true;
  reviewsError.value = '';
  allReviews.value = [];

  try {
    const { data } = await api.get('/reviews', { params: { limit } });
    const payload = data?.data ?? data;
    allReviews.value = Array.isArray(payload) ? payload : [];
  } catch (err) {
    reviewsError.value =
      err.response?.data?.message || 'Не удалось загрузить отзывы.';
  } finally {
    loadingReviews.value = false;
  }
}

function formatDate(value) {
  if (!value) {
    return 'Дата не указана';
  }

  try {
    const d = new Date(value);

    if (Number.isNaN(d.getTime())) {
      return value;
    }

    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    const hours = String(d.getHours()).padStart(2, '0');
    const minutes = String(d.getMinutes()).padStart(2, '0');

    return `${day}.${month}.${year} ${hours}:${minutes}`;
  } catch {
    return value;
  }
}

function goToSettings() {
  router.push({ name: 'settings' });
}
</script>

<style scoped>
.reviews {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.reviews__header-row {
  display: flex;
  align-items: center;
  margin-bottom: 16px; 
}

.reviews__layout {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
  gap: 24px;
}

.reviews__column-main {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.reviews__column-side {
  display: flex;
  flex-direction: column;
}

.reviews__source-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.reviews__badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 999px;
  border: 1px solid #e0e7ec;
  background: #ffffff;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
}

.reviews__badge-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 16px;
  height: 16px;
  flex-shrink: 0;
}

.reviews__badge-icon svg {
  display: block;
  width: 100%;
  height: 100%;
}

.reviews__badge-label {
  margin: 0;
  font-family: 'Mulish', sans-serif;
  font-weight: 500;
  font-size: 12px;
  color: #363740;
}

.reviews__list-card {
  border: none;
  box-shadow: none;
  background: transparent;
  padding: 0;
  border-radius: 0;
}

.reviews__loading {
  padding: 32px 0;
  text-align: center;
  font-family: 'Mulish', sans-serif;
  font-size: 13px;
  color: #6c757d;
}

.reviews__error {
  margin-top: 12px;
  font-family: 'Mulish', sans-serif;
  font-size: 13px;
  font-weight: 600;
  color: #e03131;
}

.reviews__error--compact {
  margin-top: 8px;
}

.reviews__empty {
  border: 1px dashed #dce4ea;
  border-radius: 12px;
  padding: 24px;
  text-align: center;
  background: #ffffff;
  font-family: 'Mulish', sans-serif;
  font-size: 13px;
  color: #6c757d;
}

.reviews__empty-title {
  margin: 0 0 8px;
  font-size: 16px;
  font-weight: 700;
  color: #363740;
}

.reviews__empty-text {
  margin: 0 0 16px;
}

.reviews__empty--inline {
  border-style: solid;
  text-align: left;
}

.reviews__list {
  margin: 0;
  padding: 0;
  list-style: none;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.reviews__item {
  border: 1px solid #e0e7ec;
  border-radius: 12px;
  padding: 10px 12px; 
  background: #ffffff;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.03);
}

.reviews__item-inner {
  border-radius: 10px;
  background: #f6f8fa;
  padding: 14px 18px 16px;
}

.reviews__item-header {
  display: flex;
  justify-content: space-between;
  gap: 16px;
}

.reviews__item-meta-block {
  min-width: 0;
}

.reviews__item-meta {
  margin: 0;
  font-family: 'Mulish', sans-serif;
  font-size: 12px;
  font-weight: 700;
  color: #363740;
}

.reviews__item-branch {
  margin-left: 8px;
}

.reviews__item-author {
  margin: 4px 0 0;
  font-family: 'Mulish', sans-serif;
  font-size: 12px;
  font-weight: 700;
  color: #363740;
}

.reviews__item-phone {
  margin: 2px 0 0;
  font-family: 'Mulish', sans-serif;
  font-size: 11px;
  color: #6c757d;
}

.reviews__stars {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 4px;
}

.reviews__stars-row {
  display: flex;
  gap: 2px;
}

.reviews__star-icon {
  height: 16px;
  width: auto;          
  display: block;
  flex-shrink: 0;
  object-fit: contain;
}

.reviews__star-icon--inactive {
  opacity: 0.25;
}

.reviews__item-body {
  margin-top: 12px;
}

.reviews__item-text {
  margin: 0;
  font-family: 'Mulish', sans-serif;
  font-size: 12px;
  line-height: 1.5;
  color: #252733;
}

.reviews__rating-card-inner {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.reviews__rating-main {
  display: flex;
  align-items: center;
  gap: 10px;
}

.reviews__rating-number {
  font-family: 'Mulish', sans-serif;
  font-size: 40px;
  font-weight: 600;
  line-height: 1;
  color: #363740;
}

.reviews__rating-stars {
  display: flex;
  gap: 4px;
  align-items: center;
}

.reviews__rating-star {
  display: inline-flex;
}

.reviews__rating-star-icon {
  width: 23px;
  height: 22px;
  display: block;
}

.reviews__rating-star-icon--empty {
  opacity: 0.7;
}

.reviews__rating-divider {
  margin: 8px 0 6px;
  height: 1px;
  background: #e0e7ec;
}

.reviews__rating-count {
  margin: 0;
  font-family: 'Mulish', sans-serif;
  font-size: 12px;
  font-weight: 700;
  color: #363740;
}

@media (max-width: 960px) {
  .reviews__layout {
    grid-template-columns: 1fr;
  }

  .reviews__column-side {
    order: -1;
    margin-top: 0;
  }
}
</style>
