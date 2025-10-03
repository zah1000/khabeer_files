import { createApp } from 'vue';
import QuizApp from '../components/QuizApp.vue';

const app = createApp(QuizApp);
const el = document.getElementById('vue-quiz-app');

app.mount(el);
