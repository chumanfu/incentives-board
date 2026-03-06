import { reactive } from 'vue';
import axios from 'axios';

export const boardStore = {
  install(app) {
    app.config.globalProperties.$board = boardState;
  },
};

export const boardState = reactive({
  user: null,
  tiles: [],
  loading: true,
  error: null,

  async fetchUser() {
    try {
      const { data } = await axios.get('/api/user');
      this.user = data.user;
      return data.user;
    } catch {
      this.user = null;
      return null;
    }
  },

  async fetchTiles() {
    this.loading = true;
    try {
      const { data } = await axios.get('/api/board');
      this.tiles = data.tiles || [];
      this.error = null;
    } catch (e) {
      this.error = e.response?.data?.message || 'Failed to load board';
    } finally {
      this.loading = false;
    }
  },

  async addTile(payload) {
    const { data } = await axios.post('/api/board/tiles', payload);
    this.tiles.push(data.tile);
    return data.tile;
  },

  /** Calls the spin API and returns the result. Does not update the board; call applySpinResult after the wheel animation. */
  async spinWheel(payload) {
    const { data } = await axios.post('/api/board/spin', payload);
    return data;
  },

  /** Merges tiles from a spin result into the board (call this after the wheel animation finishes). outcome can be 'donuts' to mark the main tile. */
  applySpinResult(tiles, outcome) {
    const newTiles = (tiles || []).map((t, i) => {
      if (outcome === 'donuts' && i === 0) return { ...t, donuts_win: true };
      return t;
    });
    newTiles.forEach((t) => {
      if (!this.tiles.find((x) => x.id === t.id)) this.tiles.push(t);
    });
  },

  async deleteTile(id) {
    await axios.delete(`/api/board/tiles/${id}`);
    this.tiles = this.tiles.filter((t) => t.id !== id);
  },

  loginRedirect() {
    // Full page navigation so the same session is used when Google redirects back (avoids InvalidStateException).
    window.location.href = import.meta.env.VITE_APP_URL
      ? `${import.meta.env.VITE_APP_URL}/auth/google`
      : '/auth/google';
  },

  async logout() {
    await axios.post('/api/logout');
    this.user = null;
  }
});
