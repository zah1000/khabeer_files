import './bootstrap';

import Alpine from 'alpinejs';
import { createApp } from 'vue';
import QuizApp from './components/QuizApp.vue';

const app = createApp(QuizApp);
app.mount('#vue-quiz-app');
window.Alpine = Alpine;

Alpine.start();

import './bootstrap';
import 'tinymce/tinymce';
import 'tinymce/skins/ui/oxide/skin.min.css';
import 'tinymce/skins/content/default/content.min.css';
import 'tinymce/skins/content/default/content.css';
import 'tinymce/icons/default/icons';
import 'tinymce/themes/silver/theme';
import 'tinymce/models/dom/model';
import 'tinymce/plugins/preview/plugin';
import 'tinymce/plugins/importcss/plugin';
import 'tinymce/plugins/searchreplace/plugin';
import 'tinymce/plugins/autolink/plugin';
import 'tinymce/plugins/autosave/plugin';
import 'tinymce/plugins/save/plugin';
import 'tinymce/plugins/directionality/plugin';
import 'tinymce/plugins/code/plugin';
import 'tinymce/plugins/visualblocks/plugin';
import 'tinymce/plugins/visualchars/plugin';
import 'tinymce/plugins/fullscreen/plugin';
import 'tinymce/plugins/image/plugin';
import 'tinymce/plugins/link/plugin';
import 'tinymce/plugins/media/plugin';
import 'tinymce/plugins/codesample/plugin';
import 'tinymce/plugins/table/plugin';
import 'tinymce/plugins/charmap/plugin';
import 'tinymce/plugins/pagebreak/plugin';
import 'tinymce/plugins/nonbreaking/plugin';
import 'tinymce/plugins/anchor/plugin';
import 'tinymce/plugins/insertdatetime/plugin';
import 'tinymce/plugins/advlist/plugin';
import 'tinymce/plugins/lists/plugin';
import 'tinymce/plugins/wordcount/plugin';
import 'tinymce/plugins/help/plugin';
import 'tinymce/plugins/help/js/i18n/keynav/en';
import 'tinymce/plugins/quickbars/plugin';
import 'tinymce/plugins/emoticons/plugin';
import 'tinymce/plugins/emoticons/js/emojis';
import 'tinymce/plugins/accordion/plugin';
import '@dimakorotkov/tinymce-mathjax/plugin.min.js';


console.log("Initializing TinyMCE...");
tinymce.init({
    selector: 'textarea',
    license_key: 'gpl',
    skin: false,
    content_css: false,
    plugins: [
      'preview', 'importcss', 'searchreplace', 'mathjax',
      'autolink', 'autosave', 'save', 'directionality', 'code',
      'visualblocks', 'visualchars', 'fullscreen', 'image',
      'link', 'media', 'codesample', 'table', 'charmap',
      'pagebreak', 'nonbreaking', 'anchor', 'insertdatetime',
      'advlist', 'lists', 'wordcount', 'help', 'quickbars',
      'emoticons', 'accordion'
    ],
    menubar: ['file', 'edit', 'view', 'insert', 'format', 'tools', 'table', 'help'],
    toolbar: 'undo redo | blocks fontfamily fontsize | mathjax | code | bold italic underline strikethrough | link image media table | align lineheight | checklist numlist bullist indent outdent | removeformat',
  
    // إعدادات MathJax
    mathjax: {
      lib: 'https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-mml-chtml.js',
      symbols: { start: '\\(', end: '\\)' }
    },
  
    // نضيف CSS داخل iframe
    content_style: `
      body { direction: rtl; text-align: right; font-family: "Amiri", "Scheherazade", serif; }
      .mjx-container { direction: rtl !important; text-align: right !important; }
    `,
  
    // تشغيل MathJax بعد أي تحديث
    setup: function (editor) {
      editor.on('change keyup SetContent', function () {
        if (window.MathJax) {
          const iframe = editor.iframeElement;
          if (iframe && iframe.contentWindow && iframe.contentWindow.document) {
            MathJax.typesetPromise([iframe.contentWindow.document.body]);
          }
        }
      });
    },
  
    directionality: 'rtl',
    language: 'ar',
  });
  

console.log("Initializing TinyMCE... 123123 ");
