/**
 * ملف JavaScript الرئيسي لنظام تسجيل الطلاب
 * يدعم جميع الوظائف التفاعلية
 * المؤلف: MiniMax Agent
 */

$(document).ready(function() {
    
    // إعداد CSRF Token
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    
    // دالة عامة للطلبات AJAX
    function makeAjaxRequest(url, data = {}, method = 'POST', showLoader = true) {
        if (showLoader) {
            $('body').addClass('loading');
        }
        
        return $.ajax({
            url: url,
            method: method,
            data: {
                ...data,
                csrf_token: csrfToken
            },
            dataType: 'json'
        }).always(function() {
            if (showLoader) {
                $('body').removeClass('loading');
            }
        });
    }
    
    // دالة عامة لعرض التنبيهات
    function showAlert(message, type = 'info', autoClose = true) {
        const alertId = 'alert_' + Date.now();
        const alertClass = 'alert alert-' + type;
        const iconClass = getAlertIcon(type);
        
        const alertHtml = `
            <div class="${alertClass}" id="${alertId}">
                <i class="${iconClass}"></i>
                <span>${message}</span>
                <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        $('.main-content').prepend(alertHtml);
        
        if (autoClose) {
            setTimeout(() => {
                $(`#${alertId}`).fadeOut(500, function() {
                    $(this).remove();
                });
            }, 5000);
        }
    }
    
    function getAlertIcon(type) {
        switch(type) {
            case 'success': return 'fas fa-check-circle';
            case 'error': return 'fas fa-exclamation-circle';
            case 'warning': return 'fas fa-exclamation-triangle';
            default: return 'fas fa-info-circle';
        }
    }
    
    // دالة عامة لعرض النماذج المنبثقة
    function showModal(title, message, type = 'info', onOk = null) {
        $('#modalTitle').text(title);
        $('#modalMessage').html(message);
        
        const modal = $('#alertModal');
        modal.show();
        
        $('#modalOk').off('click').on('click', function() {
            modal.hide();
            if (onOk && typeof onOk === 'function') {
                onOk();
            }
        });
        
        $('.close').off('click').on('click', function() {
            modal.hide();
        });
        
        // إغلاق النافذة عند النقر خارجها
        $(window).off('click.modal').on('click.modal', function(e) {
            if ($(e.target).is(modal)) {
                modal.hide();
            }
        });
    }
    
    // دالة للتحقق من صحة النماذج
    function validateForm(form) {
        let isValid = true;
        const errors = [];
        
        // التحقق من الحقول المطلوبة
        form.find('[required]').each(function() {
            const field = $(this);
            const value = field.val().trim();
            
            if (!value) {
                field.addClass('is-invalid');
                errors.push(`حقل ${field.prev('label').text()} مطلوب`);
                isValid = false;
            } else {
                field.removeClass('is-invalid');
            }
            
            // التحقق من البريد الإلكتروني
            if (field.attr('type') === 'email' && value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    field.addClass('is-invalid');
                    errors.push('صيغة البريد الإلكتروني غير صحيحة');
                    isValid = false;
                }
            }
            
            // التحقق من رقم الهاتف
            if (field.attr('name') === 'phone' && value) {
                const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,}$/;
                if (!phoneRegex.test(value)) {
                    field.addClass('is-invalid');
                    errors.push('صيغة رقم الهاتف غير صحيحة');
                    isValid = false;
                }
            }
        });
        
        return { isValid, errors };
    }
    
    // تبديل المظهر (فاتح/داكن)
    const themeToggle = $('#themeToggle');
    const body = $('body');
    
    themeToggle.on('click', function() {
        body.toggleClass('dark');
        
        const isDark = body.hasClass('dark');
        const icon = $(this).find('i');
        
        if (isDark) {
            icon.removeClass('fa-moon').addClass('fa-sun');
        } else {
            icon.removeClass('fa-sun').addClass('fa-moon');
        }
        
        // حفظ تفضيل المظهر
        localStorage.setItem('theme', isDark ? 'dark' : 'light');
    });
    
    // تحميل تفضيل المظهر المحفوظ
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        body.addClass('dark');
        themeToggle.find('i').removeClass('fa-moon').addClass('fa-sun');
    }
    
    // التعامل مع النماذج
    $('form').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const url = form.attr('action') || window.location.href;
        const method = form.attr('method') || 'POST';
        const formData = new FormData(this);
        
        // التحقق من صحة النماذج
        const validation = validateForm(form);
        
        if (!validation.isValid) {
            showAlert('يرجى تصحيح الأخطاء التالية:\n' + validation.errors.join('\n'), 'error');
            return;
        }
        
        // إضافة CSRF Token
        formData.append('csrf_token', csrfToken);
        
        // إظهار رسالة تحميل
        showAlert('جاري المعالجة...', 'info', false);
        
        $.ajax({
            url: url,
            method: method,
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(response) {
            // إزالة رسالة التحميل
            $('.alert').first().remove();
            
            if (response.success) {
                showAlert(response.message || 'تم الحفظ بنجاح', 'success');
                
                if (response.redirect) {
                    setTimeout(() => {
                        window.location.href = response.redirect;
                    }, 1500);
                }
                
                // إعادة تحميل الصفحة إذا طُلب
                if (response.reload) {
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                }
                
            } else {
                showAlert(response.message || 'حدث خطأ', 'error');
            }
        }).fail(function(xhr) {
            $('.alert').first().remove();
            
            let errorMessage = 'حدث خطأ في الاتصال';
            
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            } else if (xhr.status === 403) {
                errorMessage = 'غير مصرح لك بتنفيذ هذا الإجراء';
            } else if (xhr.status === 429) {
                errorMessage = 'محاولات كثيرة. حاول مرة أخرى لاحقاً';
            }
            
            showAlert(errorMessage, 'error');
        });
    });
    
    // التعامل مع الحقول
    $('input, textarea, select').on('blur change', function() {
        const field = $(this);
        const value = field.val().trim();
        
        // إزالة رسائل الخطأ عند الكتابة
        field.removeClass('is-invalid');
        
        // التحقق الفوري للبريد الإلكتروني
        if (field.attr('type') === 'email' && value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                field.addClass('is-invalid');
            }
        }
        
        // التحقق الفوري لرقم الهاتف
        if (field.attr('name') === 'phone' && value) {
            const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,}$/;
            if (!phoneRegex.test(value)) {
                field.addClass('is-invalid');
            }
        }
    });
    
    // عداد الحروف للنصوص الطويلة
    $('textarea[maxlength]').each(function() {
        const textarea = $(this);
        const maxLength = parseInt(textarea.attr('maxlength'));
        const counter = $('<div class="form-text"><span class="char-count">0</span> / ' + maxLength + ' حرف</div>');
        
        textarea.after(counter);
        
        textarea.on('input', function() {
            const currentLength = $(this).val().length;
            counter.find('.char-count').text(currentLength);
            
            if (currentLength > maxLength * 0.9) {
                counter.addClass('text-warning');
            } else {
                counter.removeClass('text-warning');
            }
        });
    });
    
    // تفعيل Tooltips
    $('[title]').each(function() {
        const element = $(this);
        const title = element.attr('title');
        element.removeAttr('title');
        
        element.hover(
            function() {
                const tooltip = $('<div class="tooltip">' + title + '</div>');
                $('body').append(tooltip);
                tooltip.css({
                    position: 'absolute',
                    background: '#333',
                    color: 'white',
                    padding: '5px 10px',
                    borderRadius: '4px',
                    fontSize: '12px',
                    zIndex: 10000,
                    pointerEvents: 'none'
                });
                
                const offset = element.offset();
                tooltip.css({
                    top: offset.top - tooltip.outerHeight() - 5,
                    right: offset.right
                });
            },
            function() {
                $('.tooltip').remove();
            }
        );
    });
    
    // تفعيل الـ Popovers
    $('[data-toggle="popover"]').popover();
    
    // تفعيل DataTables إذا كانت موجودة
    if ($.fn.DataTable) {
        $('.data-table').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Arabic.json'
            },
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']]
        });
    }
    
    // تفعيل Chart.js إذا كانت موجودة
    if (typeof Chart !== 'undefined') {
        $('.chart-canvas').each(function() {
            const canvas = $(this);
            const ctx = canvas[0].getContext('2d');
            
            new Chart(ctx, {
                type: canvas.data('chart-type') || 'line',
                data: JSON.parse(canvas.attr('data-chart-data') || '{}'),
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
    }
    
    // تفعيل Select2 إذا كان موجود
    if ($.fn.select2) {
        $('.select2').select2({
            language: {
                noResults: function() {
                    return "لا توجد نتائج";
                },
                searching: function() {
                    return "جاري البحث...";
                }
            }
        });
    }
    
    // تفعيل Upload Preview للصور
    $('.upload-preview').each(function() {
        const input = $(this);
        const preview = $('<div class="image-preview"><img></div>');
        
        input.after(preview);
        
        input.on('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.find('img').attr('src', e.target.result).show();
                };
                reader.readAsDataURL(file);
            }
        });
    });
    
    // تفعيل العد التنازلي لل-rate limiting
    $('.countdown').each(function() {
        const element = $(this);
        const endTime = new Date(element.data('end-time'));
        
        function updateCountdown() {
            const now = new Date().getTime();
            const distance = endTime.getTime() - now;
            
            if (distance < 0) {
                element.text('تم إلغاء الحظر');
                return;
            }
            
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            
            element.text(`${minutes}:${seconds.toString().padStart(2, '0')}`);
        }
        
        updateCountdown();
        setInterval(updateCountdown, 1000);
    });
    
    // تفعيل Scroll to Top
    const scrollTop = $('<button class="scroll-top" title="العودة للأعلى"><i class="fas fa-arrow-up"></i></button>');
    $('body').append(scrollTop);
    
    $(window).on('scroll', function() {
        if ($(this).scrollTop() > 100) {
            scrollTop.fadeIn();
        } else {
            scrollTop.fadeOut();
        }
    });
    
    scrollTop.on('click', function() {
        $('html, body').animate({ scrollTop: 0 }, 500);
    });
    
    // تفعيل Confirm Dialogs
    $('[data-confirm]').on('click', function(e) {
        e.preventDefault();
        const message = $(this).data('confirm');
        const url = $(this).attr('href') || $(this).data('url');
        
        showModal('تأكيد', message, 'warning', function() {
            if (url) {
                window.location.href = url;
            } else {
                // إذا كان هناك form data-confirm
                const form = $(this).closest('form');
                if (form.length) {
                    form.submit();
                }
            }
        });
    });
    
    // تفعيل Auto-save للنماذج الطويلة
    $('form[data-autosave]').each(function() {
        const form = $(this);
        let saveTimeout;
        
        form.find('input, textarea, select').on('change input', function() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(function() {
                const formData = form.serialize();
                localStorage.setItem('autosave_' + form.attr('id'), formData);
            }, 2000);
        });
        
        // استعادة البيانات المحفوظة
        const savedData = localStorage.getItem('autosave_' + form.attr('id'));
        if (savedData) {
            const params = new URLSearchParams(savedData);
            params.forEach((value, key) => {
                form.find(`[name="${key}"]`).val(value);
            });
        }
        
        // مسح البيانات المحفوظة عند الحفظ الناجح
        form.on('submit', function() {
            setTimeout(function() {
                localStorage.removeItem('autosave_' + form.attr('id'));
            }, 1000);
        });
    });
    
    // تفعيل Table Row Selection
    $('.table-checkable').on('change', 'input[type="checkbox"]', function() {
        const table = $(this).closest('table');
        const selected = table.find('tbody input[type="checkbox"]:checked').length;
        
        table.find('thead input[type="checkbox"]').prop('checked', selected === table.find('tbody input[type="checkbox"]').length);
        
        // تفعيل/إلغاء تفعيل الإجراءات الجماعية
        const bulkActions = table.closest('.card').find('.bulk-actions');
        if (selected > 0) {
            bulkActions.show();
            bulkActions.find('.selected-count').text(selected);
        } else {
            bulkActions.hide();
        }
    });
    
    // تفعيل المعاينة السريعة للبيانات
    $('[data-preview]').on('click', function() {
        const url = $(this).data('preview');
        
        $.get(url)
            .done(function(data) {
                showModal('معاينة', data, 'info');
            })
            .fail(function() {
                showAlert('فشل في تحميل المعاينة', 'error');
            });
    });
    
    // تفعيل Lazy Loading للصور
    $('img[data-src]').each(function() {
        const img = $(this);
        const src = img.data('src');
        
        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    img.attr('src', src).removeAttr('data-src');
                    observer.unobserve(img[0]);
                }
            });
        });
        
        observer.observe(img[0]);
    });
    
    // تفعيل Print & Export
    $('.print-btn').on('click', function() {
        window.print();
    });
    
    $('.export-btn').on('click', function() {
        const format = $(this).data('format') || 'pdf';
        const url = $(this).data('url') || window.location.href;
        
        if (format === 'csv') {
            // إنشاء رابط تحميل CSV
            const link = document.createElement('a');
            link.href = url + '&export=csv';
            link.download = 'export.csv';
            link.click();
        } else {
            // فتح نافذة الطباعة
            window.open(url + '&print=1', '_blank');
        }
    });
    
    // تفعيل Accessibility
    $('button, a').attr('tabindex', '0');
    
    // إضافة أصوات التنبيه (اختياري)
    function playNotificationSound(type) {
        if (typeof Audio !== 'undefined') {
            let soundFile;
            switch(type) {
                case 'success': soundFile = 'sounds/success.mp3'; break;
                case 'error': soundFile = 'sounds/error.mp3'; break;
                case 'warning': soundFile = 'sounds/warning.mp3'; break;
                default: soundFile = 'sounds/notification.mp3';
            }
            
            const audio = new Audio(soundFile);
            audio.volume = 0.3;
            audio.play().catch(function(e) {
                // تجاهل الأخطاء في حالة عدم وجود الملف
            });
        }
    }
    
    // تصدير الوظائف العامة
    window.CourseRegistration = {
        showAlert: showAlert,
        showModal: showModal,
        makeAjaxRequest: makeAjaxRequest,
        validateForm: validateForm,
        playNotificationSound: playNotificationSound
    };
    
    console.log('🚀 تم تحميل نظام تسجيل الطلاب بنجاح');
});