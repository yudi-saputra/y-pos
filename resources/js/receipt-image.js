/** Watermark nama toko: baris bergelombang, miring 45 derajat, memenuhi kertas width x height. */
function drawWatermark(ctx, width, height, name) {
    const amplitude = 11;
    const frequency = (2 * Math.PI) / 130;
    const rowGap = 40;

    ctx.save();
    ctx.font = '600 11px sans-serif';
    ctx.fillStyle = 'rgba(0, 0, 0, 0.08)';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    // Per huruf, supaya tiap huruf bisa miring mengikuti lengkung gelombang.
    const chars = [...`${name.toUpperCase()}  •  `].map((char) => ({ char, advance: ctx.measureText(char).width + 1 }));
    const period = chars.reduce((sum, { advance }) => sum + advance, 0);

    // Putar di titik tengah; baris dibuat sejauh setengah diagonal agar sudut kertas ikut terisi.
    ctx.translate(width / 2, height / 2);
    ctx.rotate(-Math.PI / 4);

    const reach = Math.hypot(width, height) / 2 + rowGap;
    const rows = Math.ceil(reach / rowGap);

    for (let row = -rows; row <= rows; row++) {
        // Baris berselang mulai setengah teks lebih awal supaya tidak membentuk kolom.
        let x = -reach - (Math.abs(row % 2) * (period / 2));

        for (let i = 0; x < reach; i++) {
            const { char, advance } = chars[i % chars.length];
            const center = x + advance / 2;

            ctx.save();
            ctx.translate(center, row * rowGap + amplitude * Math.sin(frequency * center));
            ctx.rotate(Math.atan(amplitude * frequency * Math.cos(frequency * center)));
            ctx.fillText(char, 0, 0);
            ctx.restore();

            x += advance;
        }
    }

    ctx.restore();
}

/**
 * Pasang watermark sebagai latar semua kertas struk ([data-watermark="Nama Toko"]).
 * Digambar ulang tiap ukuran kertas berubah (isi dimuat, ganti 58/80mm).
 */
export function initReceiptWatermarks() {
    const observer = new ResizeObserver((entries) => entries.forEach(({ target }) => {
        const { offsetWidth: width, offsetHeight: height } = target;

        if (! width || ! height) {
            return;
        }

        const canvas = document.createElement('canvas');
        canvas.width = width * 2;
        canvas.height = height * 2;

        const ctx = canvas.getContext('2d');
        ctx.scale(2, 2);
        drawWatermark(ctx, width, height, target.dataset.watermark);

        target.style.backgroundImage = `url(${canvas.toDataURL()})`;
        target.style.backgroundSize = 'cover';
    }));

    document.querySelectorAll('[data-watermark]').forEach((paper) => observer.observe(paper));
}

/**
 * Struk di layar → gambar PNG, tanpa pustaka tambahan (harus jalan offline).
 * Posisi huruf, garis, dan logo dibaca dari tata letak browser, jadi gambarnya
 * sama persis dengan yang tampil.
 * ponytail: hanya teks, garis atas/bawah, dan <img> (isi struk); bukan penggambar HTML umum.
 */
export async function receiptToBlob(element, scale = 3) {
    await document.fonts?.ready;

    // Logo dimuat ulang dari origin halaman ini: APP_URL yang berbeda akan "mengotori" canvas.
    const logos = await Promise.all([...element.querySelectorAll('img')].map(async (img) => {
        const copy = new Image();
        copy.src = new URL(img.src).pathname;

        try {
            await copy.decode();
        } catch {
            return null;
        }

        return { img, copy };
    }));

    const origin = element.getBoundingClientRect();
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(origin.width * scale);
    canvas.height = Math.ceil(origin.height * scale);

    const ctx = canvas.getContext('2d');
    ctx.scale(scale, scale);
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, origin.width, origin.height);

    if (element.dataset.watermark) {
        drawWatermark(ctx, origin.width, origin.height, element.dataset.watermark);
    }

    for (const node of element.querySelectorAll('*')) {
        const style = getComputedStyle(node);
        const box = node.getBoundingClientRect();

        for (const [side, y] of [['Top', box.top], ['Bottom', box.bottom - 1]]) {
            const width = parseFloat(style[`border${side}Width`]);

            if (width > 0 && box.width > 0) {
                ctx.strokeStyle = style[`border${side}Color`];
                ctx.lineWidth = width;
                ctx.setLineDash(style[`border${side}Style`] === 'dashed' ? [4, 3] : []);
                ctx.beginPath();
                ctx.moveTo(box.left - origin.left, y - origin.top + width / 2);
                ctx.lineTo(box.right - origin.left, y - origin.top + width / 2);
                ctx.stroke();
            }
        }
    }

    for (const logo of logos.filter(Boolean)) {
        const box = logo.img.getBoundingClientRect();
        // Sama dengan object-fit: contain.
        const fit = Math.min(box.width / logo.copy.naturalWidth, box.height / logo.copy.naturalHeight) || 0;
        const width = logo.copy.naturalWidth * fit;
        const height = logo.copy.naturalHeight * fit;

        ctx.drawImage(logo.copy, box.left - origin.left + (box.width - width) / 2, box.top - origin.top + (box.height - height) / 2, width, height);
    }

    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    const range = document.createRange();
    ctx.textBaseline = 'middle';

    for (let text = walker.nextNode(); text; text = walker.nextNode()) {
        const style = getComputedStyle(text.parentElement);
        ctx.font = `${style.fontStyle} ${style.fontWeight} ${style.fontSize} ${style.fontFamily}`;
        ctx.fillStyle = style.color;

        // Per huruf supaya pemenggalan baris mengikuti browser apa adanya.
        let index = 0;

        for (const char of text.data) {
            range.setStart(text, index);
            index += char.length;
            range.setEnd(text, index);

            const box = range.getClientRects()[0];

            if (box && box.width > 0 && char.trim() !== '') {
                ctx.fillText(char, box.left - origin.left, box.top - origin.top + box.height / 2);
            }
        }
    }

    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('Gambar struk gagal dibuat.'))), 'image/png');
    });
}
