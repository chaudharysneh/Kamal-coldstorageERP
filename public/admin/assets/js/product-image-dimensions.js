(function(window, document) {
    'use strict';

    var editor = {
        modalEl: null,
        canvas: null,
        ctx: null,
        baseImage: null,
        logoImage: null,
        defaultLogoUrl: '/admin/assets/img/logo.png',
        currentFile: null,
        onApply: null,
        initialized: false,

        init: function(options) {
            options = options || {};
            if (options.defaultLogoUrl) {
                this.defaultLogoUrl = options.defaultLogoUrl;
            }
            this.modalEl = document.getElementById('productImageDimensionsModal');
            this.canvas = document.getElementById('dimEditorCanvas');
            if (!this.modalEl || !this.canvas) {
                return;
            }
            this.ctx = this.canvas.getContext('2d');
            if (!this.initialized) {
                this.bindEvents();
                this.loadLogo(this.defaultLogoUrl);
                this.initialized = true;
            }
        },

        loadLogo: function(src) {
            var self = this;
            var img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = function() {
                self.logoImage = img;
                self.render();
            };
            img.onerror = function() {
                self.logoImage = null;
            };
            img.src = src;
        },

        bindEvents: function() {
            var self = this;
            var controlIds = [
                'dimShowLogo', 'dimLogoPosition', 'dimLogoSize',
                'dimTheme', 'dimFontScale',
                'dimEnableWidth', 'dimWidthText', 'dimWidthPos', 'dimWidthOffset',
                'dimEnableHeight', 'dimHeightText', 'dimHeightPos', 'dimHeightOffset',
                'dimEnableLength', 'dimLengthText', 'dimLengthPos', 'dimLengthOffset'
            ];

            controlIds.forEach(function(id) {
                var el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', function() { self.render(); });
                    el.addEventListener('change', function() { self.render(); });
                }
            });

            var customLogoInput = document.getElementById('dimCustomLogo');
            if (customLogoInput) {
                customLogoInput.addEventListener('change', function(e) {
                    var file = e.target.files && e.target.files[0];
                    if (!file) return;
                    var reader = new FileReader();
                    reader.onload = function(ev) {
                        self.loadLogo(ev.target.result);
                    };
                    reader.readAsDataURL(file);
                });
            }

            var applyBtn = document.getElementById('dimApplyBtn');
            if (applyBtn) {
                applyBtn.addEventListener('click', function() {
                    self.applyToImage();
                });
            }
        },

        openForPendingFile: function(file, onApply) {
            this.init();
            if (!this.modalEl || !this.canvas || !file) {
                return;
            }

            var self = this;
            this.currentFile = file;
            this.onApply = typeof onApply === 'function' ? onApply : null;

            var reader = new FileReader();
            reader.onload = function(e) {
                var img = new Image();
                img.onload = function() {
                    self.baseImage = img;
                    self.canvas.width = img.naturalWidth || img.width;
                    self.canvas.height = img.naturalHeight || img.height;
                    self.render();

                    if (window.bootstrap && window.bootstrap.Modal) {
                        var modal = window.bootstrap.Modal.getOrCreateInstance(self.modalEl);
                        modal.show();
                    } else if (window.jQuery) {
                        window.jQuery(self.modalEl).modal('show');
                    }
                };
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        val: function(id) {
            var el = document.getElementById(id);
            return el ? el.value : '';
        },

        checked: function(id) {
            var el = document.getElementById(id);
            return el ? !!el.checked : false;
        },

        render: function() {
            if (!this.ctx || !this.baseImage) {
                return;
            }
            var ctx = this.ctx;
            var w = this.canvas.width;
            var h = this.canvas.height;

            ctx.clearRect(0, 0, w, h);
            ctx.drawImage(this.baseImage, 0, 0, w, h);

            var theme = this.val('dimTheme') || 'dark';
            var color = theme === 'light' ? '#ffffff' : '#2b1b12';
            var fontScale = (parseFloat(this.val('dimFontScale')) || 100) / 100;
            var baseUnit = Math.max(12, Math.min(w, h) * 0.036 * fontScale);

            // Draw Logo
            if (this.checked('dimShowLogo') && this.logoImage) {
                var logoPct = (parseFloat(this.val('dimLogoSize')) || 18) / 100;
                var logoW = w * logoPct;
                var ratio = (this.logoImage.naturalHeight || this.logoImage.height) / (this.logoImage.naturalWidth || this.logoImage.width || 1);
                var logoH = logoW * ratio;
                var pad = Math.min(w, h) * 0.03;
                var pos = this.val('dimLogoPosition') || 'top-left';
                var lx = pad;
                var ly = pad;

                if (pos === 'top-right') {
                    lx = w - logoW - pad;
                    ly = pad;
                } else if (pos === 'bottom-left') {
                    lx = pad;
                    ly = h - logoH - pad;
                } else if (pos === 'bottom-right') {
                    lx = w - logoW - pad;
                    ly = h - logoH - pad;
                }
                ctx.drawImage(this.logoImage, lx, ly, logoW, logoH);
            }

            // Draw Width (Horizontal)
            if (this.checked('dimEnableWidth')) {
                var wText = this.val('dimWidthText').trim();
                var wPos = this.val('dimWidthPos') || 'top';
                var wOff = (parseFloat(this.val('dimWidthOffset')) || 14) / 100;
                var y = wPos === 'top' ? h * wOff : h * (1 - wOff);
                var x1 = w * 0.25;
                var x2 = w * 0.75;
                this.drawHorizontalDimension(x1, x2, y, wText, color, baseUnit, wPos === 'top');
            }

            // Draw Height (Vertical)
            if (this.checked('dimEnableHeight')) {
                var hText = this.val('dimHeightText').trim();
                var hPos = this.val('dimHeightPos') || 'right';
                var hOff = (parseFloat(this.val('dimHeightOffset')) || 16) / 100;
                var x = hPos === 'right' ? w * (1 - hOff) : w * hOff;
                var y1 = h * 0.22;
                var y2 = h * 0.78;
                this.drawVerticalDimension(x, y1, y2, hText, color, baseUnit, hPos === 'right');
            }

            // Draw Length (Vertical / Extra)
            if (this.checked('dimEnableLength')) {
                var lText = this.val('dimLengthText').trim();
                var lPos = this.val('dimLengthPos') || 'right';
                var lOff = (parseFloat(this.val('dimLengthOffset')) || 26) / 100;
                var lxPos = lPos === 'right' ? w * (1 - lOff) : w * lOff;
                var ly1 = h * 0.12;
                var ly2 = h * 0.85;
                this.drawVerticalDimension(lxPos, ly1, ly2, lText, color, baseUnit, lPos === 'right');
            }
        },

        drawHorizontalDimension: function(x1, x2, y, text, color, fontSize, labelAbove) {
            var ctx = this.ctx;
            var lineW = Math.max(2, fontSize * 0.08);
            var head = fontSize * 0.38;

            ctx.save();
            ctx.strokeStyle = color;
            ctx.fillStyle = color;
            ctx.lineWidth = lineW;

            // Main line
            ctx.beginPath();
            ctx.moveTo(x1, y);
            ctx.lineTo(x2, y);
            ctx.stroke();

            // Left arrow head
            ctx.beginPath();
            ctx.moveTo(x1, y);
            ctx.lineTo(x1 + head, y - head * 0.55);
            ctx.lineTo(x1 + head, y + head * 0.55);
            ctx.closePath();
            ctx.fill();

            // Right arrow head
            ctx.beginPath();
            ctx.moveTo(x2, y);
            ctx.lineTo(x2 - head, y - head * 0.55);
            ctx.lineTo(x2 - head, y + head * 0.55);
            ctx.closePath();
            ctx.fill();

            // Dashed end guides
            ctx.setLineDash([lineW * 2, lineW * 1.5]);
            ctx.beginPath();
            ctx.moveTo(x1, y - fontSize * 0.45);
            ctx.lineTo(x1, y + fontSize * 0.45);
            ctx.moveTo(x2, y - fontSize * 0.45);
            ctx.lineTo(x2, y + fontSize * 0.45);
            ctx.stroke();
            ctx.setLineDash([]);

            if (text) {
                ctx.font = 'bold ' + Math.round(fontSize) + 'px sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = labelAbove ? 'bottom' : 'top';
                var ty = labelAbove ? y - fontSize * 0.3 : y + fontSize * 0.3;
                ctx.fillText(text, (x1 + x2) / 2, ty);
            }
            ctx.restore();
        },

        drawVerticalDimension: function(x, y1, y2, text, color, fontSize, labelRight) {
            var ctx = this.ctx;
            var lineW = Math.max(2, fontSize * 0.08);
            var head = fontSize * 0.38;

            ctx.save();
            ctx.strokeStyle = color;
            ctx.fillStyle = color;
            ctx.lineWidth = lineW;

            // Main line
            ctx.beginPath();
            ctx.moveTo(x, y1);
            ctx.lineTo(x, y2);
            ctx.stroke();

            // Top arrow head
            ctx.beginPath();
            ctx.moveTo(x, y1);
            ctx.lineTo(x - head * 0.55, y1 + head);
            ctx.lineTo(x + head * 0.55, y1 + head);
            ctx.closePath();
            ctx.fill();

            // Bottom arrow head
            ctx.beginPath();
            ctx.moveTo(x, y2);
            ctx.lineTo(x - head * 0.55, y2 - head);
            ctx.lineTo(x + head * 0.55, y2 - head);
            ctx.closePath();
            ctx.fill();

            // Dashed end guides
            ctx.setLineDash([lineW * 2, lineW * 1.5]);
            ctx.beginPath();
            ctx.moveTo(x - fontSize * 0.45, y1);
            ctx.lineTo(x + fontSize * 0.45, y1);
            ctx.moveTo(x - fontSize * 0.45, y2);
            ctx.lineTo(x + fontSize * 0.45, y2);
            ctx.stroke();
            ctx.setLineDash([]);

            if (text) {
                ctx.font = 'bold ' + Math.round(fontSize) + 'px sans-serif';
                ctx.textAlign = labelRight ? 'left' : 'right';
                ctx.textBaseline = 'middle';
                var tx = labelRight ? x + fontSize * 0.35 : x - fontSize * 0.35;
                ctx.fillText(text, tx, (y1 + y2) / 2);
            }
            ctx.restore();
        },

        applyToImage: function() {
            if (!this.canvas || !this.currentFile) {
                return;
            }
            var self = this;
            var originalName = this.currentFile.name || 'product.png';
            var baseName = originalName.replace(/\.[^.]+$/, '');
            var newName = baseName + '_dim.png';

            this.canvas.toBlob(function(blob) {
                if (!blob) return;
                var newFile = new File([blob], newName, {
                    type: 'image/png',
                    lastModified: Date.now()
                });
                if (self.onApply) {
                    self.onApply(newFile);
                }
                if (window.bootstrap && window.bootstrap.Modal) {
                    var modal = window.bootstrap.Modal.getInstance(self.modalEl);
                    if (modal) modal.hide();
                } else if (window.jQuery) {
                    window.jQuery(self.modalEl).modal('hide');
                }
            }, 'image/png');
        }
    };

    window.ProductImageDimensionsEditor = editor;
})(window, document);
