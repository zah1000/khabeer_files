import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import javascriptObfuscator from 'rollup-plugin-javascript-obfuscator'

// 👇 هنا تضع الكائن
const obfOptions = {
  "compact": true,
  "controlFlowFlattening": true,
  "controlFlowFlatteningThreshold": 0.75,
  "deadCodeInjection": true,
  "deadCodeInjectionThreshold": 0.2,
  "debugProtection": false,
  "disableConsoleOutput": true,
  "identifierNamesGenerator": "hexadecimal",
  "numbersToExpressions": true,
  "renameGlobals": true,
  "rotateStringArray": true,
  "selfDefending": true,
  "simplify": true,
  "splitStrings": true,
  "splitStringsChunkLength": 6,
  "stringArray": true,
  "stringArrayEncoding": ["base64"],
  "stringArrayThreshold": 1,
  "transformObjectKeys": true,
  "unicodeEscapeSequence": false
}

export default defineConfig({
  plugins: [
    vue(),
    laravel({
      input: [
        'resources/css/app.css',
        'resources/js/app.js',
      ],
      refresh: true,
    }),

    //  استدعاء الـ Obfuscator مع الإعدادات
    {
      ...javascriptObfuscator(
        obfOptions,
        [
          /vendor\..*\.js$/i,
          /manifest\..*\.js$/i
        ]
      ),
      apply: 'build'
    }
  ],
  build: {
    sourcemap: false,
    minify: 'terser',
    terserOptions: {
      compress: {
        drop_console: true,
        drop_debugger: true
      }
    }
  }
})
