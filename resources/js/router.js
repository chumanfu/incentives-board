import { createRouter, createWebHistory } from 'vue-router';
import Board from './views/Board.vue';

export default createRouter({
  history: createWebHistory('/'),
  routes: [
    { path: '/', name: 'board', component: Board },
  ],
});
