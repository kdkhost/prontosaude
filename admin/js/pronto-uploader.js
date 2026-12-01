/**
 * Pronto Saúde - Upload Global de Imagens com Drag & Drop Padronizado
 * Sistema de Dropzone com Imagem 100% Contida no Box e Informações de Dimensão no Hover
 * Suporte Global a todos os formulários do painel administrativo
 * UTF-8 No BOM
 */

(function () {
  'use strict';

  function initImageDropzones(container) {
    container = container || document;
    const fileInputs = container.querySelectorAll('input[type="file"]');

    fileInputs.forEach(input => {
      // Evita duplicar se já foi inicializado ou se pertence a dropzone customizada dedicada
      if (
        input.dataset.dropzoneInitialized === 'true' ||
        input.dataset.noDropzone === 'true' ||
        input.classList.contains('no-dropzone') ||
        input.closest('#seoDropzone, .ps-seo-dropzone, .upload-dropzone')
      ) {
        return;
      }
      input.dataset.dropzoneInitialized = 'true';

      // Verifica se é campo de imagem
      const name = (input.getAttribute('name') || '').toLowerCase();
      const accept = (input.getAttribute('accept') || '').toLowerCase();
      const isImage = accept.includes('image') ||
        name.includes('photo') ||
        name.includes('foto') ||
        name.includes('logo') ||
        name.includes('favicon') ||
        name.includes('banner') ||
        name.includes('imagem') ||
        name.includes('img') ||
        name.includes('pic');

      if (!isImage && !accept.includes('image')) return;

      // 1. Resolução inteligente de Dimensão Recomendada
      function getRecommendedDimension(el) {
        if (el.dataset.dimension) return el.dataset.dimension;
        const parentDim = el.closest('[data-dimension]');
        if (parentDim && parentDim.dataset.dimension) return parentDim.dataset.dimension;

        const currentPath = window.location.pathname.toLowerCase();
        const fieldName = (el.getAttribute('name') || '').toLowerCase();

        if (currentPath.includes('popup')) return '600 x 400 px';
        if (currentPath.includes('slider')) return '1920 x 800 px';
        if (currentPath.includes('advertisement-home')) {
          const tabPane = el.closest('.tab-pane');
          if (tabPane && tabPane.id === 'tab_1') return '349 x 144 px';
          return '960 x 250 px';
        }
        if (currentPath.includes('advertisement-sidebar')) return '500 x 500 px';
        if (currentPath.includes('advertisement-category')) return '750 x 120 px';
        if (fieldName.includes('favicon')) return '64 x 64 px';
        if (fieldName.includes('logo_dark') || fieldName.includes('logodark')) return '240 x 60 px';
        if (fieldName.includes('logo')) return '240 x 60 px';
        if (fieldName.includes('og_image') || fieldName.includes('ogimage')) return '1200 x 630 px';
        if (currentPath.includes('doctor') || fieldName.includes('doctor') || fieldName.includes('medico')) {
          if (fieldName.includes('banner')) return '1920 x 450 px';
          return '600 x 750 px';
        }
        if (currentPath.includes('news') || currentPath.includes('noticia')) return '1200 x 630 px';
        if (currentPath.includes('service') || currentPath.includes('servico')) return '800 x 550 px';
        if (currentPath.includes('department') || currentPath.includes('departamento')) return '800 x 550 px';
        if (currentPath.includes('pricing-plan') || fieldName.includes('plan')) return '400 x 260 px';
        if (currentPath.includes('partner') || currentPath.includes('convenio')) return '300 x 120 px';
        if (currentPath.includes('testimonial')) return '300 x 300 px';
        if (currentPath.includes('photo')) return '1000 x 650 px';
        if (currentPath.includes('pwa')) {
          if (fieldName.includes('512')) return '512 x 512 px';
          return '192 x 192 px';
        }
        if (currentPath.includes('user') || currentPath.includes('profile')) return '400 x 400 px';
        if (fieldName.includes('banner')) return '1920 x 450 px';

        return '';
      }

      const recommendedDim = getRecommendedDimension(input);

      // 2. Busca Imagem Existente (via data-existing-img ou elementos estáticos prévios)
      let existingImgSrc = input.dataset.existingImg || '';
      const parentFormGroup = input.closest('.form-group, .mb-3, .card-body, div');
      
      if (!existingImgSrc && parentFormGroup) {
        const existingImg = parentFormGroup.querySelector('img:not(.brand-image):not(.user-image):not(#mockupPopupImg)');
        if (existingImg && existingImg.getAttribute('src')) {
          existingImgSrc = existingImg.getAttribute('src');
          // Oculta o container pai para evitar badges órfãos soltos na tela
          const oldContainer = existingImg.closest('.position-relative, .d-flex');
          if (oldContainer && oldContainer !== parentFormGroup) {
            oldContainer.style.setProperty('display', 'none', 'important');
          } else {
            existingImg.style.setProperty('display', 'none', 'important');
          }
        }
      }

      // Limpa qualquer badge órfão de dimensão que estivesse solto fora do input
      if (parentFormGroup) {
        parentFormGroup.querySelectorAll('.badge').forEach(b => {
          if (b.textContent.includes('600x400') || b.textContent.includes('x') && b.textContent.includes('px')) {
            if (!b.closest('.ps-dropzone')) {
              b.style.setProperty('display', 'none', 'important');
            }
          }
        });
      }

      // 3. Montagem da Estrutura HTML do Dropzone Padronizado
      const wrapper = document.createElement('div');
      wrapper.className = 'ps-dropzone-wrapper my-2';

      const dropzone = document.createElement('div');
      dropzone.className = 'ps-dropzone';

      const emptyRecommendedBadge = recommendedDim 
        ? `<div class="ps-empty-hover-dim badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill mt-2">
             <i class="bi bi-arrows-fullscreen me-1"></i>Padrão recomendado: ${recommendedDim}
           </div>`
        : '';

      dropzone.innerHTML = `
        <!-- Estado Vazio (Sem Imagem) -->
        <div class="ps-dropzone-content">
          <div class="ps-dropzone-icon">
            <i class="bi bi-cloud-arrow-up-fill"></i>
          </div>
          <div class="fw-bold fs-6 mb-1 text-body">Arraste e solte sua imagem aqui</div>
          <p class="text-body-secondary small mb-1">ou <span class="text-primary text-decoration-underline fw-semibold">clique para selecionar do dispositivo</span></p>
          <div class="d-flex flex-wrap align-items-center justify-content-center gap-2 mt-2">
            <div class="badge bg-secondary-subtle text-secondary small">Formatos: JPG, PNG, GIF, WEBP</div>
            ${emptyRecommendedBadge}
          </div>
        </div>

        <!-- Estado com Imagem (Contida no Box com Hover Informativo) -->
        <div class="ps-dropzone-preview d-none">
          <div class="ps-preview-img-box">
            <img class="ps-preview-img" alt="Prévia da Imagem" />
            
            <!-- Botão de exclusão interno no canto da imagem -->
            <button type="button" class="ps-btn-remove" title="Remover imagem">
              <i class="bi bi-x-lg fs-6"></i>
            </button>

            <!-- Overlay Informativo de Dimensões Exibido Exclusivamente no HOVER -->
            <div class="ps-dropzone-hover-overlay">
              <div class="mb-1">
                <span class="ps-dim-actual-badge badge rounded-pill px-3 py-1">
                  <i class="bi bi-aspect-ratio me-1"></i> <span class="ps-dim-actual-txt">Carregando...</span>
                </span>
              </div>
              ${recommendedDim ? `
                <div class="ps-dim-recommended-text mb-1">
                  <i class="bi bi-info-circle me-1"></i> Padrão recomendado: <span>${recommendedDim}</span>
                </div>
              ` : ''}
              <div class="ps-action-hint">
                <i class="bi bi-arrow-repeat me-1"></i> <span class="ps-action-label">Clique ou arraste para substituir</span>
              </div>
            </div>
          </div>
        </div>
      `;

      // Insere na DOM no lugar exato do input
      input.parentNode.insertBefore(wrapper, input);
      wrapper.appendChild(dropzone);
      wrapper.appendChild(input);

      // Oculta o input original mantendo funcionalidade do form
      input.style.position = 'absolute';
      input.style.width = '1px';
      input.style.height = '1px';
      input.style.padding = '0';
      input.style.margin = '-1px';
      input.style.overflow = 'hidden';
      input.style.clip = 'rect(0,0,0,0)';
      input.style.border = '0';

      const contentBox    = dropzone.querySelector('.ps-dropzone-content');
      const previewBox    = dropzone.querySelector('.ps-dropzone-preview');
      const previewImg    = dropzone.querySelector('.ps-preview-img');
      const dimActualTxt  = dropzone.querySelector('.ps-dim-actual-txt');
      const actionLabel   = dropzone.querySelector('.ps-action-label');
      const removeBtn     = dropzone.querySelector('.ps-btn-remove');

      function exibirImagemNoDropzone(src, infoTexto) {
        if (!src) {
          limparDropzone();
          return;
        }
        previewImg.src = src;
        const tmp = new Image();
        tmp.onload = function () {
          dimActualTxt.textContent = `${this.naturalWidth} x ${this.naturalHeight} px`;
          if (infoTexto) {
            actionLabel.textContent = `${infoTexto} • Clique para trocar`;
          } else {
            actionLabel.textContent = 'Imagem ativa no sistema • Clique para trocar';
          }
        };
        tmp.onerror = function () {
          dimActualTxt.textContent = 'Imagem ativa';
        };
        tmp.src = src;
        contentBox.classList.add('d-none');
        previewBox.classList.remove('d-none');
      }

      function limparDropzone() {
        input.value = '';
        previewImg.src = '';
        dimActualTxt.textContent = '';
        previewBox.classList.add('d-none');
        contentBox.classList.remove('d-none');
      }

      // Se já tinha imagem existente, renderiza dentro do box
      if (existingImgSrc && existingImgSrc.trim() !== '') {
        exibirImagemNoDropzone(existingImgSrc, 'Imagem ativa no sistema');
      }

      // Dispara seleção ao clicar no box (exceto no botão X)
      dropzone.addEventListener('click', (e) => {
        if (e.target.closest('.ps-btn-remove')) return;
        input.click();
      });

      // Eventos de Drag & Drop
      ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.add('ps-dragover');
        });
      });

      ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
          e.preventDefault();
          e.stopPropagation();
          dropzone.classList.remove('ps-dragover');
        });
      });

      dropzone.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt && dt.files;
        if (files && files.length > 0) {
          input.files = files;
          processarArquivo(files[0]);
        }
      });

      input.addEventListener('change', () => {
        if (input.files && input.files.length > 0) {
          processarArquivo(input.files[0]);
        }
      });

      function processarArquivo(file) {
        if (!file.type.startsWith('image/')) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({
              icon: 'warning',
              title: 'Formato Inválido',
              text: 'Selecione apenas arquivos de imagem válidos (JPG, PNG, GIF ou WEBP).'
            });
          } else if (typeof toastr !== 'undefined') {
            toastr.warning('Selecione apenas arquivos de imagem válidos.');
          }
          return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
          const sizeKb = (file.size / 1024).toFixed(1);
          exibirImagemNoDropzone(e.target.result, `${file.name} (${sizeKb} KB)`);

          // Dispara evento customizado para outros scripts ouvirem se necessário
          input.dispatchEvent(new CustomEvent('dropzone:image-loaded', { 
            detail: { src: e.target.result, file: file },
            bubbles: true 
          }));

          if (typeof toastr !== 'undefined') {
            toastr.info(`Imagem selecionada: ${file.name}`, 'Arquivo Pronto');
          }
        };
        reader.readAsDataURL(file);
      }

      // Botão de remover imagem interno (X)
      removeBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        limparDropzone();
        
        // Dispara evento de limpeza
        input.dispatchEvent(new CustomEvent('dropzone:cleared', { bubbles: true }));

        const removeHidden = document.getElementById('inputRemoveImage');
        if (removeHidden) removeHidden.value = '1';

        const useDefaultHidden = document.getElementById('inputUseDefaultImage');
        if (useDefaultHidden) useDefaultHidden.value = '0';

        if (typeof toastr !== 'undefined') {
          toastr.info('Imagem removida.', 'Dropzone');
        }
      });

      // Suporte a comandos externos programáticos
      input.addEventListener('dropzone:set-image', (e) => {
        if (e.detail && e.detail.src) {
          exibirImagemNoDropzone(e.detail.src, e.detail.label || 'Imagem Padrão');
        }
      });

      input.addEventListener('dropzone:clear', () => {
        limparDropzone();
      });
    });
  }

  window.initImageDropzones = initImageDropzones;

  document.addEventListener('DOMContentLoaded', () => {
    initImageDropzones();
  });
})();
