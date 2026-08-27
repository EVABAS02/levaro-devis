import { defineConfig } from 'vite'
import tailwindcss from '@tailwindcss/vite'
import { resolve } from 'path'

export default defineConfig({
  plugins: [tailwindcss()],
  server: {
    port: 5174,
    open: true,
  },
  build: {
    rollupOptions: {
      input: {
        main: resolve(__dirname, 'index.html'),
        login: resolve(__dirname, 'login.html'),
        signup: resolve(__dirname, 'signup.html'),
        newProject: resolve(__dirname, 'new-project.html'),
        editProject: resolve(__dirname, 'edit-project.html'),
        settings: resolve(__dirname, 'settings.html'),
      },
    },
  },
})
