/**
 * Client Dashboard JavaScript v1.3.0
 * Complete functionality with Forms tab
 */

(function($) {
    'use strict';

    // State Management
    const state = {
        currentPage: 1,
        totalPages: 1,
        isLoading: false,
        editingPostId: null,
        deleteType: null,
        deleteId: null,
        // Flyers
        flyerPage: 1,
        flyerTotalPages: 1,
        selectedFile: null,
        // Statistics
        statsPeriod: 30,
        trafficChart: null,
        sourcesChart: null,
        browsersChart: null,
        platformsChart: null,
        // Forms
        formPage: 1,
        formTotalPages: 1,
        formFields: []
    };

    // Initialize Dashboard
    $(document).ready(function() {
        if ($('#clientDashboard').length === 0) return;
        
        initTabs();
        initEditor();
        initThumbnailUpload();
        initArticleForm();
        initArticleManagement();
        initFlyers();
        initForms();
        
        // Initialize statistics if WP Statistics is available
        if (cdAjax.hasWpStats) {
            initStatistics();
        }
        
        // Load initial tab content
        const firstTab = $('#clientDashboard').data('first-tab');
        if (firstTab === 'flyers') {
            loadFlyers();
        } else if (firstTab === 'forms') {
            loadFormEntries();
        } else if (firstTab === 'stats') {
            loadAllStatistics();
        }
    });

    // ==========================================
    // TAB NAVIGATION
    // ==========================================
    function initTabs() {
        $('.cd-tab').on('click', function() {
            const tabId = $(this).data('tab');
            
            $('.cd-tab').removeClass('active');
            $(this).addClass('active');
            
            $('.cd-tab-content').removeClass('active');
            $('#tab-' + tabId).addClass('active');
            
            // Load content based on tab
            if (tabId === 'manage' && $('#articlesList').children('.cd-article-card').length === 0) {
                loadArticles();
            }
            
            if (tabId === 'flyers' && $('#flyersGrid').children('.cd-flyer-card').length === 0) {
                loadFlyers();
            }
            
            if (tabId === 'forms' && $('#formEntriesTable').children('.cd-form-entries-table').length === 0) {
                loadFormEntries();
            }
            
            if (tabId === 'stats') {
                loadAllStatistics();
            }
        });
    }

    // ==========================================
    // RICH TEXT EDITOR
    // ==========================================
    function initEditor() {
        $('.cd-editor-btn').on('click', function() {
            const command = $(this).data('command');
            const value = $(this).data('value') || null;
            
            if (command === 'createLink') {
                const url = prompt('Entrez l\'URL du lien:');
                if (url) {
                    document.execCommand(command, false, url);
                }
            } else if (command === 'formatBlock' && value) {
                document.execCommand(command, false, '<' + value + '>');
            } else {
                document.execCommand(command, false, value);
            }
            
            $('#articleContent').focus();
        });
    }

    // ==========================================
    // THUMBNAIL UPLOAD
    // ==========================================
    function initThumbnailUpload() {
        $('#thumbnailPreview').on('click', function() {
            if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
                showToast('Erreur: Médiathèque non disponible', 'error');
                return;
            }
            
            const frame = wp.media({
                title: 'Sélectionner une image',
                button: { text: 'Utiliser cette image' },
                multiple: false,
                library: { type: 'image' }
            });
            
            frame.on('select', function() {
                const attachment = frame.state().get('selection').first().toJSON();
                $('#thumbnailId').val(attachment.id);
                $('#thumbnailPreview')
                    .html('<img src="' + (attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url) + '" alt="">')
                    .addClass('has-image');
                $('#removeThumbnail').show();
            });
            
            frame.open();
        });
        
        $('#removeThumbnail').on('click', function(e) {
            e.stopPropagation();
            $('#thumbnailId').val('');
            $('#thumbnailPreview')
                .removeClass('has-image')
                .html(`
                    <div class="cd-thumbnail-placeholder">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21,15 16,10 5,21"/>
                        </svg>
                        <span>Cliquez pour ajouter une image</span>
                    </div>
                `);
            $(this).hide();
        });
    }

    // ==========================================
    // ARTICLE FORM
    // ==========================================
    function initArticleForm() {
        $('#createArticleForm').on('submit', function(e) {
            e.preventDefault();
            
            const title = $('#articleTitle').val().trim();
            const content = $('#articleContent').html();
            const excerpt = $('#articleExcerpt').val().trim();
            const status = $('input[name="articleStatus"]:checked').val();
            const thumbnailId = $('#thumbnailId').val();
            const category = $('#articleCategory').val();
            const postId = $('#editPostId').val();
            
            if (!title) {
                showToast('Veuillez entrer un titre', 'error');
                return;
            }
            
            const action = postId ? 'cd_update_article' : 'cd_create_article';
            const data = {
                action: action,
                nonce: cdAjax.nonce,
                title: title,
                content: content,
                excerpt: excerpt,
                status: status,
                thumbnail_id: thumbnailId,
                category: category
            };
            
            if (postId) {
                data.post_id = postId;
            }
            
            setLoading(true);
            
            $.post(cdAjax.ajaxurl, data, function(response) {
                setLoading(false);
                
                if (response.success) {
                    showToast(response.data.message, 'success');
                    resetForm();
                    
                    if ($('#tab-manage').hasClass('active') || postId) {
                        loadArticles();
                    }
                } else {
                    showToast(response.data.message || 'Une erreur est survenue', 'error');
                }
            }).fail(function() {
                setLoading(false);
                showToast('Erreur de connexion', 'error');
            });
        });
        
        $('#resetForm').on('click', resetForm);
    }

    function resetForm() {
        $('#editPostId').val('');
        $('#articleTitle').val('');
        $('#articleContent').html('');
        $('#articleExcerpt').val('');
        $('input[name="articleStatus"][value="draft"]').prop('checked', true);
        $('#thumbnailId').val('');
        $('#thumbnailPreview')
            .removeClass('has-image')
            .html(`
                <div class="cd-thumbnail-placeholder">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <polyline points="21,15 16,10 5,21"/>
                    </svg>
                    <span>Cliquez pour ajouter une image</span>
                </div>
            `);
        $('#removeThumbnail').hide();
        $('#articleCategory').val('0');
        $('#submitBtnText').text('Enregistrer l\'article');
    }

    // ==========================================
    // ARTICLE MANAGEMENT
    // ==========================================
    function initArticleManagement() {
        $('#searchArticles').on('input', debounce(function() {
            state.currentPage = 1;
            loadArticles();
        }, 300));
        
        $('#filterStatus').on('change', function() {
            state.currentPage = 1;
            loadArticles();
        });
        
        $('#refreshArticles').on('click', function() {
            loadArticles();
        });
        
        $('#prevPage').on('click', function() {
            if (state.currentPage > 1) {
                state.currentPage--;
                loadArticles();
            }
        });
        
        $('#nextPage').on('click', function() {
            if (state.currentPage < state.totalPages) {
                state.currentPage++;
                loadArticles();
            }
        });
        
        // Modal handlers
        $('#cancelDelete, .cd-modal-backdrop').on('click', closeModal);
        
        $('#confirmDelete').on('click', function() {
            if (state.deleteType === 'article') {
                deleteArticle(state.deleteId);
            } else if (state.deleteType === 'flyer') {
                deleteFlyer(state.deleteId);
            }
        });
    }

    function loadArticles() {
        const search = $('#searchArticles').val();
        const statusFilter = $('#filterStatus').val();
        
        $('#articlesList').html(`
            <div class="cd-loading">
                <div class="cd-spinner"></div>
                <span>Chargement des articles...</span>
            </div>
        `);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_articles',
            nonce: cdAjax.nonce,
            paged: state.currentPage,
            search: search,
            status_filter: statusFilter
        }, function(response) {
            if (response.success) {
                renderArticles(response.data);
            } else {
                $('#articlesList').html('<div class="cd-empty-state"><p>Erreur lors du chargement</p></div>');
            }
        });
    }

    function renderArticles(data) {
        const container = $('#articlesList');
        
        if (data.articles.length === 0) {
            container.html(`
                <div class="cd-empty-state">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/>
                        <polyline points="14,2 14,8 20,8"/>
                    </svg>
                    <p>Aucun article trouvé</p>
                </div>
            `);
            $('#articlesPagination').hide();
            return;
        }
        
        let html = '';
        data.articles.forEach(function(article) {
            const thumbnail = article.thumbnail 
                ? `<img src="${article.thumbnail}" alt="">`
                : `<div class="cd-article-thumbnail-placeholder">
                       <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                           <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                           <circle cx="8.5" cy="8.5" r="1.5"/>
                           <polyline points="21,15 16,10 5,21"/>
                       </svg>
                   </div>`;
            
            html += `
                <div class="cd-article-card" data-id="${article.id}">
                    <div class="cd-article-thumbnail">${thumbnail}</div>
                    <div class="cd-article-info">
                        <h3 class="cd-article-title">${escapeHtml(article.title)}</h3>
                        <p class="cd-article-excerpt">${escapeHtml(article.excerpt)}</p>
                        <div class="cd-article-meta">
                            <span class="cd-status-badge ${article.status}">${article.status_label}</span>
                            ${article.category ? `<span>📁 ${escapeHtml(article.category)}</span>` : ''}
                            <span>📅 ${article.date}</span>
                        </div>
                    </div>
                    <div class="cd-article-actions">
                        <a href="${article.permalink}" target="_blank" class="cd-action-btn" title="Voir">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </a>
                        <button type="button" class="cd-action-btn cd-action-edit" data-id="${article.id}" title="Modifier">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button type="button" class="cd-action-btn cd-action-delete" data-id="${article.id}" title="Supprimer">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3,6 5,6 21,6"/><path d="M19,6v14a2,2,0,0,1-2,2H7a2,2,0,0,1-2-2V6m3,0V4a2,2,0,0,1,2-2h4a2,2,0,0,1,2,2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                        </button>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
        
        // Pagination
        state.totalPages = data.pages;
        state.currentPage = data.current_page;
        
        if (data.pages > 1) {
            $('#articlesPagination').show();
            $('#paginationInfo').text(`Page ${data.current_page} sur ${data.pages}`);
            $('#prevPage').prop('disabled', data.current_page <= 1);
            $('#nextPage').prop('disabled', data.current_page >= data.pages);
        } else {
            $('#articlesPagination').hide();
        }
        
        // Event handlers
        $('.cd-action-edit').on('click', function() {
            editArticle($(this).data('id'));
        });
        
        $('.cd-action-delete').on('click', function() {
            state.deleteType = 'article';
            state.deleteId = $(this).data('id');
            openModal('deleteModal');
        });
    }

    function editArticle(postId) {
        setLoading(true);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_article',
            nonce: cdAjax.nonce,
            post_id: postId
        }, function(response) {
            setLoading(false);
            
            if (response.success) {
                const article = response.data;
                
                $('#editPostId').val(article.id);
                $('#articleTitle').val(article.title);
                $('#articleContent').html(article.content);
                $('#articleExcerpt').val(article.excerpt);
                $(`input[name="articleStatus"][value="${article.status}"]`).prop('checked', true);
                $('#articleCategory').val(article.category_id);
                
                if (article.thumbnail_id && article.thumbnail_url) {
                    $('#thumbnailId').val(article.thumbnail_id);
                    $('#thumbnailPreview')
                        .html(`<img src="${article.thumbnail_url}" alt="">`)
                        .addClass('has-image');
                    $('#removeThumbnail').show();
                }
                
                $('#submitBtnText').text('Mettre à jour');
                
                // Switch to create tab
                $('.cd-tab').removeClass('active');
                $('.cd-tab[data-tab="create"]').addClass('active');
                $('.cd-tab-content').removeClass('active');
                $('#tab-create').addClass('active');
                
                $('html, body').animate({ scrollTop: $('#clientDashboard').offset().top - 20 }, 300);
            } else {
                showToast('Erreur lors du chargement de l\'article', 'error');
            }
        });
    }

    function deleteArticle(postId) {
        setLoading(true);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_delete_article',
            nonce: cdAjax.nonce,
            post_id: postId
        }, function(response) {
            setLoading(false);
            closeModal();
            
            if (response.success) {
                showToast(response.data.message, 'success');
                loadArticles();
            } else {
                showToast(response.data.message || 'Erreur lors de la suppression', 'error');
            }
        });
    }

    // ==========================================
    // FLYERS MANAGEMENT
    // ==========================================
    function initFlyers() {
        const uploadArea = $('#flyerUploadArea');
        const fileInput = $('#flyerFileInput');
        
        // Click to upload
        uploadArea.on('click', function() {
            fileInput.click();
        });
        
        // File selected
        fileInput.on('change', function() {
            if (this.files && this.files[0]) {
                handleFlyerFile(this.files[0]);
            }
        });
        
        // Drag and drop
        uploadArea.on('dragover dragenter', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).addClass('drag-over');
        });
        
        uploadArea.on('dragleave dragend', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
        });
        
        uploadArea.on('drop', function(e) {
            e.preventDefault();
            e.stopPropagation();
            $(this).removeClass('drag-over');
            
            const files = e.originalEvent.dataTransfer.files;
            if (files && files[0]) {
                handleFlyerFile(files[0]);
            }
        });
        
        // Cancel upload
        $('#cancelFlyerUpload').on('click', resetFlyerForm);
        
        // Upload button
        $('#uploadFlyerBtn').on('click', uploadFlyer);
        
        // Pagination
        $('#prevFlyerPage').on('click', function() {
            if (state.flyerPage > 1) {
                state.flyerPage--;
                loadFlyers();
            }
        });
        
        $('#nextFlyerPage').on('click', function() {
            if (state.flyerPage < state.flyerTotalPages) {
                state.flyerPage++;
                loadFlyers();
            }
        });
    }

    function handleFlyerFile(file) {
        const allowedTypes = ['image/png', 'image/jpeg', 'image/jpg', 'application/pdf'];
        
        if (!allowedTypes.includes(file.type)) {
            showToast('Type de fichier non autorisé. Utilisez PNG, JPG ou PDF.', 'error');
            return;
        }
        
        state.selectedFile = file;
        
        // Show form
        $('#flyerUploadArea').hide();
        $('#flyerForm').show();
        
        // Set title from filename
        const fileName = file.name.replace(/\.[^/.]+$/, '');
        $('#flyerTitle').val(fileName);
        $('#flyerFileName').text(file.name);
        
        // Preview
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#flyerPreviewImage').attr('src', e.target.result).show();
                $('#flyerPreviewPdf').hide();
            };
            reader.readAsDataURL(file);
        } else {
            $('#flyerPreviewImage').hide();
            $('#flyerPreviewPdf').show();
        }
    }

    function uploadFlyer() {
        if (!state.selectedFile) {
            showToast('Veuillez sélectionner un fichier', 'error');
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'cd_upload_flyer');
        formData.append('nonce', cdAjax.nonce);
        formData.append('flyer', state.selectedFile);
        formData.append('title', $('#flyerTitle').val());
        
        setLoading(true);
        
        $.ajax({
            url: cdAjax.ajaxurl,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                setLoading(false);
                
                if (response.success) {
                    showToast(response.data.message, 'success');
                    resetFlyerForm();
                    loadFlyers();
                } else {
                    showToast(response.data.message || 'Erreur lors de l\'upload', 'error');
                }
            },
            error: function() {
                setLoading(false);
                showToast('Erreur de connexion', 'error');
            }
        });
    }

    function resetFlyerForm() {
        state.selectedFile = null;
        $('#flyerFileInput').val('');
        $('#flyerTitle').val('');
        $('#flyerPreviewImage').attr('src', '').hide();
        $('#flyerPreviewPdf').hide();
        $('#flyerForm').hide();
        $('#flyerUploadArea').show();
    }

    function loadFlyers() {
        $('#flyersGrid').html(`
            <div class="cd-loading">
                <div class="cd-spinner"></div>
                <span>Chargement des flyers...</span>
            </div>
        `);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_flyers',
            nonce: cdAjax.nonce,
            paged: state.flyerPage
        }, function(response) {
            if (response.success) {
                renderFlyers(response.data);
            } else {
                $('#flyersGrid').html('<div class="cd-empty-state"><p>Erreur lors du chargement</p></div>');
            }
        });
    }

    function renderFlyers(data) {
        const container = $('#flyersGrid');
        
        if (data.flyers.length === 0) {
            container.html(`
                <div class="cd-empty-state" style="grid-column: 1 / -1;">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14,2 14,8 20,8"/>
                    </svg>
                    <p>Aucun flyer uploadé</p>
                </div>
            `);
            $('#flyersPagination').hide();
            return;
        }
        
        let html = '';
        data.flyers.forEach(function(flyer) {
            const preview = flyer.is_pdf 
                ? `<div class="cd-flyer-card-pdf">
                       <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                           <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                           <polyline points="14,2 14,8 20,8"/>
                       </svg>
                       <span>PDF</span>
                   </div>`
                : `<img src="${flyer.preview_url}" alt="">`;
            
            html += `
                <div class="cd-flyer-card" data-id="${flyer.id}">
                    <div class="cd-flyer-card-preview">${preview}</div>
                    <div class="cd-flyer-card-info">
                        <h4 class="cd-flyer-card-title">${escapeHtml(flyer.title)}</h4>
                        <span class="cd-flyer-card-date">📅 ${flyer.date}</span>
                        <div class="cd-flyer-card-actions">
                            <a href="${flyer.file_url}" target="_blank" class="cd-btn cd-btn-outline cd-btn-sm">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7,10 12,15 17,10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                Télécharger
                            </a>
                            <button type="button" class="cd-btn cd-btn-ghost cd-btn-sm cd-flyer-delete" data-id="${flyer.id}">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3,6 5,6 21,6"/><path d="M19,6v14a2,2,0,0,1-2,2H7a2,2,0,0,1-2-2V6m3,0V4a2,2,0,0,1,2-2h4a2,2,0,0,1,2,2v2"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        
        container.html(html);
        
        // Pagination
        state.flyerTotalPages = data.pages;
        state.flyerPage = data.current_page;
        
        if (data.pages > 1) {
            $('#flyersPagination').show();
            $('#flyerPaginationInfo').text(`Page ${data.current_page} sur ${data.pages}`);
            $('#prevFlyerPage').prop('disabled', data.current_page <= 1);
            $('#nextFlyerPage').prop('disabled', data.current_page >= data.pages);
        } else {
            $('#flyersPagination').hide();
        }
        
        // Delete handler
        $('.cd-flyer-delete').on('click', function() {
            state.deleteType = 'flyer';
            state.deleteId = $(this).data('id');
            openModal('deleteModal');
        });
    }

    function deleteFlyer(flyerId) {
        setLoading(true);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_delete_flyer',
            nonce: cdAjax.nonce,
            flyer_id: flyerId
        }, function(response) {
            setLoading(false);
            closeModal();
            
            if (response.success) {
                showToast(response.data.message, 'success');
                loadFlyers();
            } else {
                showToast(response.data.message || 'Erreur lors de la suppression', 'error');
            }
        });
    }

    // ==========================================
    // FORMS MANAGEMENT
    // ==========================================
    function initForms() {
        $('#refreshForms').on('click', function() {
            loadFormEntries();
        });
        
        // Pagination
        $('#prevFormPage').on('click', function() {
            if (state.formPage > 1) {
                state.formPage--;
                loadFormEntries();
            }
        });
        
        $('#nextFormPage').on('click', function() {
            if (state.formPage < state.formTotalPages) {
                state.formPage++;
                loadFormEntries();
            }
        });
        
        // Entry modal close - all close buttons
        $(document).on('click', '#closeEntryModal, #closeEntryModalBtn', function(e) {
            e.preventDefault();
            e.stopPropagation();
            closeEntryModal();
        });
        
        $(document).on('click', '#entryModal .cd-modal-backdrop', function() {
            closeEntryModal();
        });
        
        // Close on escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                if ($('#entryModal').hasClass('active')) {
                    closeEntryModal();
                }
                if ($('#deleteModal').hasClass('active')) {
                    closeModal();
                }
            }
        });
    }
    
    function closeEntryModal() {
        $('#entryModal').removeClass('active');
        // Allow body scroll again
        $('body').css('overflow', '');
    }
    
    function openEntryModal() {
        $('#entryModal').addClass('active');
        // Prevent body scroll
        $('body').css('overflow', 'hidden');
    }

    function loadFormEntries() {
        $('#formEntriesTable').html(`
            <div class="cd-loading">
                <div class="cd-spinner"></div>
                <span>Chargement des réponses...</span>
            </div>
        `);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_form_entries',
            nonce: cdAjax.nonce,
            paged: state.formPage
        }, function(response) {
            if (response.success) {
                renderFormEntries(response.data);
            } else {
                $('#formEntriesTable').html(`
                    <div class="cd-empty-state">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                        <p>${response.data.message || 'Aucun formulaire configuré'}</p>
                    </div>
                `);
            }
        }).fail(function() {
            $('#formEntriesTable').html('<div class="cd-empty-state"><p>Erreur de connexion</p></div>');
        });
    }

    function renderFormEntries(data) {
        const container = $('#formEntriesTable');
        
        // Update form title
        $('#formTitle').text(data.form_name);
        
        // Store fields for later use
        state.formFields = data.fields;
        
        if (data.entries.length === 0) {
            container.html(`
                <div class="cd-empty-state">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>
                    <p>Aucune réponse reçue pour ce formulaire</p>
                </div>
            `);
            $('#formsPagination').hide();
            return;
        }
        
        // Build table with max 3 visible fields + actions
        const displayFields = data.fields.slice(0, 3);
        
        let html = '<table class="cd-form-entries-table">';
        html += '<thead><tr>';
        html += '<th>#</th>';
        html += '<th>Date</th>';
        displayFields.forEach(function(field) {
            html += `<th>${escapeHtml(field.name)}</th>`;
        });
        html += '<th></th>';
        html += '</tr></thead>';
        html += '<tbody>';
        
        data.entries.forEach(function(entry) {
            html += '<tr>';
            html += `<td class="cd-entry-id">#${entry.id}</td>`;
            html += `<td class="cd-entry-date">${entry.date}</td>`;
            
            displayFields.forEach(function(field) {
                let value = entry.values[field.id] || '';
                if (Array.isArray(value)) {
                    value = value.join(', ');
                }
                html += `<td class="cd-entry-value" title="${escapeHtml(value)}">${escapeHtml(truncate(value, 40))}</td>`;
            });
            
            html += `<td>
                <button type="button" class="cd-view-entry-btn" data-id="${entry.id}" title="Voir détails">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
            </td>`;
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        container.html(html);
        
        // Pagination
        state.formTotalPages = data.pages;
        state.formPage = data.current_page;
        
        if (data.pages > 1) {
            $('#formsPagination').show();
            $('#formPaginationInfo').text(`Page ${data.current_page} sur ${data.pages}`);
            $('#prevFormPage').prop('disabled', data.current_page <= 1);
            $('#nextFormPage').prop('disabled', data.current_page >= data.pages);
        } else {
            $('#formsPagination').hide();
        }
        
        // View entry handler
        $('.cd-view-entry-btn').on('click', function() {
            viewEntryDetail($(this).data('id'));
        });
    }

    function viewEntryDetail(entryId) {
        openEntryModal();
        
        $('#entryDetail').html(`
            <div class="cd-loading">
                <div class="cd-spinner"></div>
                <span>Chargement...</span>
            </div>
        `);
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_form_entry',
            nonce: cdAjax.nonce,
            entry_id: entryId
        }, function(response) {
            if (response.success) {
                renderEntryDetail(response.data);
            } else {
                $('#entryDetail').html(`<div class="cd-empty-state"><p>${response.data.message || 'Erreur lors du chargement'}</p></div>`);
            }
        }).fail(function() {
            $('#entryDetail').html(`<div class="cd-empty-state"><p>Erreur de connexion</p></div>`);
        });
    }

    function renderEntryDetail(entry) {
        let html = `
            <div class="cd-entry-detail-header">
                <span class="cd-entry-detail-id">Entrée #${entry.id}</span>
                <span class="cd-entry-detail-date">📅 ${entry.date}</span>
            </div>
        `;
        
        if (entry.user) {
            html += `<div class="cd-entry-field-user"><span>${escapeHtml(entry.user)}</span></div>`;
        }
        
        html += '<div class="cd-entry-fields-list">';
        
        entry.fields.forEach(function(field) {
            let value = field.value;
            if (Array.isArray(value)) {
                value = value.join(', ');
            }
            // Convert newlines to <br> for display
            const displayValue = escapeHtml(value || '').replace(/\n/g, '<br>');
            
            html += `
                <div class="cd-entry-field">
                    <div class="cd-entry-field-label">${escapeHtml(field.name)}</div>
                    <div class="cd-entry-field-value">${displayValue || ''}</div>
                </div>
            `;
        });
        
        html += '</div>';
        
        $('#entryDetail').html(html);
    }

    // ==========================================
    // STATISTICS
    // ==========================================
    function initStatistics() {
        // Period buttons
        $('.cd-period-btn').on('click', function() {
            $('.cd-period-btn').removeClass('active');
            $(this).addClass('active');
            state.statsPeriod = parseInt($(this).data('period'));
            loadAllStatistics();
        });
        
        // Refresh button
        $('#refreshStats').on('click', loadAllStatistics);
    }

    function loadAllStatistics() {
        loadStatsSummary();
        loadStatsChart();
        loadTopArticles();
        loadTrafficSources();
        loadBrowsers();
        loadCountries();
    }

    function loadStatsSummary() {
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_stats_summary',
            nonce: cdAjax.nonce
        }, function(response) {
            if (response.success) {
                const data = response.data;
                
                $('#statVisitorsToday').text(formatNumber(data.visitors.today));
                $('#statViewsToday').text(formatNumber(data.views.today));
                $('#statVisitorsWeek').text(formatNumber(data.visitors.week));
                $('#statVisitorsMonth').text(formatNumber(data.visitors.month));
                $('#statOnline').text(formatNumber(data.online));
                
                // Trends
                const visitorTrend = data.visitors.trend;
                const viewsTrend = data.views.trend;
                
                if (visitorTrend !== 0) {
                    const trendClass = visitorTrend > 0 ? 'up' : 'down';
                    const trendIcon = visitorTrend > 0 ? '↑' : '↓';
                    $('#statVisitorsTrend')
                        .removeClass('up down')
                        .addClass(trendClass)
                        .text(`${trendIcon} ${Math.abs(visitorTrend)}% vs hier`);
                } else {
                    $('#statVisitorsTrend').text('');
                }
                
                if (viewsTrend !== 0) {
                    const trendClass = viewsTrend > 0 ? 'up' : 'down';
                    const trendIcon = viewsTrend > 0 ? '↑' : '↓';
                    $('#statViewsTrend')
                        .removeClass('up down')
                        .addClass(trendClass)
                        .text(`${trendIcon} ${Math.abs(viewsTrend)}% vs hier`);
                } else {
                    $('#statViewsTrend').text('');
                }
            }
        });
    }

    function loadStatsChart() {
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_stats_chart',
            nonce: cdAjax.nonce,
            period: state.statsPeriod
        }, function(response) {
            if (response.success) {
                renderTrafficChart(response.data);
            }
        });
    }

    function renderTrafficChart(data) {
        const ctx = document.getElementById('trafficChart');
        if (!ctx) return;
        
        if (state.trafficChart) {
            state.trafficChart.destroy();
        }
        
        state.trafficChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Visiteurs',
                        data: data.visitors,
                        borderColor: '#2e94f4',
                        backgroundColor: 'rgba(46, 148, 244, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Pages vues',
                        data: data.views,
                        borderColor: '#8b5cf6',
                        backgroundColor: 'rgba(139, 92, 246, 0.1)',
                        fill: true,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { usePointStyle: true, padding: 20, font: { family: "'Plus Jakarta Sans', sans-serif", size: 12 } }
                    },
                    tooltip: { backgroundColor: '#0c2646', titleFont: { family: "'Plus Jakarta Sans', sans-serif" }, bodyFont: { family: "'Plus Jakarta Sans', sans-serif" }, padding: 12, cornerRadius: 8 }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 } } },
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' }, ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 } } }
                }
            }
        });
    }

    function loadTopArticles() {
        $('#topArticlesList').html('<div class="cd-loading"><div class="cd-spinner"></div></div>');
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_top_articles',
            nonce: cdAjax.nonce,
            period: state.statsPeriod
        }, function(response) {
            if (response.success) {
                renderTopArticles(response.data.articles);
            }
        });
    }

    function renderTopArticles(articles) {
        const container = $('#topArticlesList');
        
        if (articles.length === 0) {
            container.html('<div class="cd-empty-state"><p>Aucune donnée disponible</p></div>');
            return;
        }
        
        let html = '';
        articles.forEach(function(article, index) {
            const thumb = article.thumbnail ? `<img src="${article.thumbnail}" alt="">` : '';
            
            html += `
                <div class="cd-top-article">
                    <span class="cd-top-article-rank">${index + 1}</span>
                    <div class="cd-top-article-thumb">${thumb}</div>
                    <div class="cd-top-article-info">
                        <h4 class="cd-top-article-title">
                            <a href="${article.url}" target="_blank">${escapeHtml(article.title)}</a>
                        </h4>
                        <span class="cd-top-article-date">${article.date}</span>
                    </div>
                    <span class="cd-top-article-views">${formatNumber(article.views)} vues</span>
                </div>
            `;
        });
        
        container.html(html);
    }

    function loadTrafficSources() {
        $('#sourcesList').html('<div class="cd-loading"><div class="cd-spinner"></div></div>');
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_traffic_sources',
            nonce: cdAjax.nonce,
            period: state.statsPeriod
        }, function(response) {
            if (response.success) {
                renderTrafficSources(response.data);
            }
        });
    }

    function renderTrafficSources(data) {
        const ctx = document.getElementById('sourcesChart');
        if (ctx) {
            if (state.sourcesChart) {
                state.sourcesChart.destroy();
            }
            
            const categorized = data.categorized;
            const total = categorized.search + categorized.social + categorized.direct + categorized.referral;
            
            if (total > 0) {
                state.sourcesChart = new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Recherche', 'Réseaux sociaux', 'Direct', 'Referral'],
                        datasets: [{
                            data: [categorized.search, categorized.social, categorized.direct, categorized.referral],
                            backgroundColor: ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b'],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 15, font: { family: "'Plus Jakarta Sans', sans-serif", size: 11 } } }
                        },
                        cutout: '65%'
                    }
                });
            }
        }
        
        const container = $('#sourcesList');
        const categorized = data.categorized;
        
        let html = `
            <div class="cd-source-item"><div class="cd-source-icon search">🔍</div><span class="cd-source-name">Moteurs de recherche</span><span class="cd-source-count">${formatNumber(categorized.search)}</span></div>
            <div class="cd-source-item"><div class="cd-source-icon social">📱</div><span class="cd-source-name">Réseaux sociaux</span><span class="cd-source-count">${formatNumber(categorized.social)}</span></div>
            <div class="cd-source-item"><div class="cd-source-icon direct">🎯</div><span class="cd-source-name">Accès direct</span><span class="cd-source-count">${formatNumber(categorized.direct)}</span></div>
            <div class="cd-source-item"><div class="cd-source-icon referral">🔗</div><span class="cd-source-name">Autres sites</span><span class="cd-source-count">${formatNumber(categorized.referral)}</span></div>
        `;
        
        container.html(html);
    }

    function loadBrowsers() {
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_browsers',
            nonce: cdAjax.nonce,
            period: state.statsPeriod
        }, function(response) {
            if (response.success) {
                renderBrowsers(response.data);
            }
        });
    }

    function renderBrowsers(data) {
        const colors = ['#2e94f4', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'];
        
        const browsersCtx = document.getElementById('browsersChart');
        if (browsersCtx && data.browsers.length > 0) {
            if (state.browsersChart) state.browsersChart.destroy();
            state.browsersChart = new Chart(browsersCtx, {
                type: 'doughnut',
                data: {
                    labels: data.browsers.map(b => b.name),
                    datasets: [{ data: data.browsers.map(b => b.count), backgroundColor: colors.slice(0, data.browsers.length), borderWidth: 0 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 10, font: { family: "'Plus Jakarta Sans', sans-serif", size: 10 } } } }, cutout: '60%' }
            });
        }
        
        const platformsCtx = document.getElementById('platformsChart');
        if (platformsCtx && data.platforms.length > 0) {
            if (state.platformsChart) state.platformsChart.destroy();
            const pcolors = ['#8b5cf6', '#ec4899', '#06b6d4', '#84cc16', '#f97316', '#6366f1'];
            state.platformsChart = new Chart(platformsCtx, {
                type: 'doughnut',
                data: {
                    labels: data.platforms.map(p => p.name),
                    datasets: [{ data: data.platforms.map(p => p.count), backgroundColor: pcolors.slice(0, data.platforms.length), borderWidth: 0 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 10, font: { family: "'Plus Jakarta Sans', sans-serif", size: 10 } } } }, cutout: '60%' }
            });
        }
    }

    function loadCountries() {
        $('#countriesList').html('<div class="cd-loading"><div class="cd-spinner"></div></div>');
        
        $.post(cdAjax.ajaxurl, {
            action: 'cd_get_countries',
            nonce: cdAjax.nonce,
            period: state.statsPeriod
        }, function(response) {
            if (response.success) {
                renderCountries(response.data.countries);
            }
        });
    }

    function renderCountries(countries) {
        const container = $('#countriesList');
        
        if (countries.length === 0) {
            container.html('<div class="cd-empty-state"><p>Aucune donnée disponible</p></div>');
            return;
        }
        
        const maxCount = Math.max(...countries.map(c => c.count));
        const flags = {
            'FR': '🇫🇷', 'US': '🇺🇸', 'GB': '🇬🇧', 'DE': '🇩🇪', 'ES': '🇪🇸',
            'IT': '🇮🇹', 'BE': '🇧🇪', 'CH': '🇨🇭', 'CA': '🇨🇦', 'NL': '🇳🇱',
            'PT': '🇵🇹', 'BR': '🇧🇷', 'MA': '🇲🇦', 'DZ': '🇩🇿', 'TN': '🇹🇳',
            'SN': '🇸🇳', 'CI': '🇨🇮', 'CM': '🇨🇲', 'MG': '🇲🇬', 'ML': '🇲🇱',
            'JP': '🇯🇵', 'CN': '🇨🇳', 'IN': '🇮🇳', 'AU': '🇦🇺', 'RU': '🇷🇺'
        };
        
        let html = '';
        countries.forEach(function(country) {
            const percentage = Math.round((country.count / maxCount) * 100);
            const flag = flags[country.code] || '🌍';
            
            html += `
                <div class="cd-country-item">
                    <span class="cd-country-flag">${flag}</span>
                    <span class="cd-country-name">${escapeHtml(country.name)}</span>
                    <div class="cd-country-bar"><div class="cd-country-bar-fill" style="width: ${percentage}%"></div></div>
                    <span class="cd-country-count">${formatNumber(country.count)}</span>
                </div>
            `;
        });
        
        container.html(html);
    }

    // ==========================================
    // UTILITIES
    // ==========================================
    function showToast(message, type = 'info') {
        const toast = $(`
            <div class="cd-toast ${type}">
                <span>${message}</span>
                <button class="cd-toast-close">&times;</button>
            </div>
        `);
        
        $('#toastContainer').append(toast);
        
        toast.find('.cd-toast-close').on('click', function() {
            toast.remove();
        });
        
        setTimeout(function() {
            toast.fadeOut(300, function() { $(this).remove(); });
        }, 4000);
    }

    function setLoading(loading) {
        state.isLoading = loading;
        $('body').css('cursor', loading ? 'wait' : '');
    }

    function openModal(modalId) {
        $('#' + (modalId || 'deleteModal')).addClass('active');
    }

    function closeModal(modalId) {
        $('#' + (modalId || 'deleteModal')).removeClass('active');
        if (!modalId || modalId === 'deleteModal') {
            state.deleteType = null;
            state.deleteId = null;
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatNumber(num) {
        if (num === null || num === undefined) return '0';
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function truncate(str, length) {
        if (!str) return '';
        return str.length > length ? str.substring(0, length) + '...' : str;
    }

    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

})(jQuery);
