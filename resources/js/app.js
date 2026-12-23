import { createApp } from 'vue';
import HomePage from './pages/HomePage.vue';
import LessonPage from './pages/LessonPage.vue';
import QuizPage from './pages/QuizPage.vue';
import ReviewPage from './pages/ReviewPage.vue';

const pages = { HomePage, LessonPage, QuizPage, ReviewPage };
const root = document.getElementById('app');
const data = JSON.parse(document.getElementById('page-data').textContent);

createApp(pages[root.dataset.component], data).mount(root);
