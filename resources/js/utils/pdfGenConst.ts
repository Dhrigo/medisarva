import { PDFDocument, rgb, StandardFonts } from 'pdf-lib';

interface PatientData {
    nama: string;
    no_rm: string;
    tanggal_lahir: string;
    alamat: string;
}

interface ClinicData {
    nama: string;
    alamat: string;
    logo_path?: string;
    app_url?: string;
}

export async function generateConsentPdfWithSignature(
    patientData: PatientData,
    clinicData: ClinicData,
    signatureDataUrl: string
): Promise<Blob> {
    // Create a new PDF document
    const pdfDoc = await PDFDocument.create();
    const page = pdfDoc.addPage([595, 842]); // A4 size in points

    const { width, height } = page.getSize();
    const fontSize = 10;
    const titleFontSize = 12;
    const smallFontSize = 9;
    const margin = 50;

    // Embed fonts
    const font = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const fontBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);

    let yPosition = height - margin;

    // Embed logo (top-left corner) using app_url from backend
    if (clinicData.app_url && clinicData.logo_path) {
        try {
            const logoUrl = `${clinicData.app_url}/profile/${clinicData.logo_path}`;

            const logoResponse = await fetch(logoUrl);
            if (!logoResponse.ok) {
                throw new Error(`Failed to fetch logo: ${logoResponse.status} ${logoResponse.statusText}`);
            }

            const logoImageBytes = await logoResponse.arrayBuffer();

            let logoImage;
            try {
                logoImage = await pdfDoc.embedPng(logoImageBytes);
            } catch {
                try {
                    logoImage = await pdfDoc.embedJpg(logoImageBytes);
                } catch (e) {
                    console.error('Failed to embed logo as PNG or JPG:', e);
                    throw e;
                }
            }

            // Scale logo to smaller size (max 50x50 points)
            const logoSize = 50;
            const logoDims = logoImage.scale(logoSize / Math.max(logoImage.width, logoImage.height));

            // Position logo at top-left corner (with 10pt offset from top for better spacing)
            page.drawImage(logoImage, {
                x: margin,
                y: height - margin - logoDims.height + 20,
                width: logoDims.width,
                height: logoDims.height,
            });
        } catch (error) {
            console.error('Error embedding logo:', error);
        }
    } else {
        console.warn('No app_url or logo_path provided from backend');
    }

    // Header - Clinic Info (centered)
    const clinicNameWidth = fontBold.widthOfTextAtSize(clinicData.nama, 14);
    page.drawText(clinicData.nama, {
        x: (width - clinicNameWidth) / 2,
        y: yPosition,
        size: 14,
        font: fontBold,
    });
    yPosition -= 15;

    // Clinic address (centered, smaller font)
    const addressLines = clinicData.alamat.split('\n');
    addressLines.forEach(line => {
        const lineWidth = font.widthOfTextAtSize(line, smallFontSize);
        page.drawText(line, {
            x: (width - lineWidth) / 2,
            y: yPosition,
            size: smallFontSize,
            font: font,
        });
        yPosition -= 12;
    });
    yPosition -= 5;

    // Double divider line
    page.drawLine({
        start: { x: margin, y: yPosition },
        end: { x: width - margin, y: yPosition },
        thickness: 2,
        color: rgb(0, 0, 0),
    });
    yPosition -= 20;

    // Title
    const title = 'SURAT PERSETUJUAN UMUM';
    const titleWidth = fontBold.widthOfTextAtSize(title, titleFontSize);
    page.drawText(title, {
        x: (width - titleWidth) / 2,
        y: yPosition,
        size: titleFontSize,
        font: fontBold,
    });
    yPosition -= 25;

    // Patient Identity Section
    page.drawText('IDENTITAS PASIEN', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 18;

    const drawInfoRow = (label: string, value: string) => {
        page.drawText(label, {
            x: margin + 10,
            y: yPosition,
            size: fontSize,
            font: fontBold,
        });
        page.drawText(':', {
            x: margin + 130,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        page.drawText(value, {
            x: margin + 145,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    };

    drawInfoRow('Nama Lengkap', patientData.nama);
    drawInfoRow('No. Rekam Medis', patientData.no_rm);
    drawInfoRow('Tanggal Lahir', new Date(patientData.tanggal_lahir).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    }));
    drawInfoRow('Alamat', patientData.alamat);
    yPosition -= 5;

    // Consent Statement
    page.drawText('PERNYATAAN PERSETUJUAN', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 15;

    const consentText = `Saya yang bertanda tangan di bawah ini, menyatakan setuju untuk menerima pelayanan kesehatan di ${clinicData.nama} dengan ketentuan sebagai berikut:`;
    const wrappedText = wrapText(consentText, width - 2 * margin, fontSize, font);
    wrappedText.forEach(line => {
        page.drawText(line, {
            x: margin,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    });
    yPosition -= 5;

    // Section 1
    page.drawText('1. PERSETUJUAN PELAYANAN KESEHATAN', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 13;

    const section1Text = 'Saya menyetujui untuk dilakukan pemeriksaan fisik, prosedur diagnostik, pengobatan, dan tindakan medis rutin lainnya yang dianggap perlu oleh dokter atau tenaga medis demi kepentingan kesehatan saya. Saya memahami bahwa tindakan medis tertentu (seperti bedah minor) memerlukan persetujuan khusus tambahan (Informed Consent).';
    const wrapped1 = wrapText(section1Text, width - 2 * margin, fontSize, font);
    wrapped1.forEach(line => {
        page.drawText(line, {
            x: margin,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    });
    yPosition -= 5;

    // Section 2
    page.drawText('2. HAK DAN KEWAJIBAN PASIEN', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 13;

    const section2Text = 'Saya menyatakan telah membaca/mendapatkan penjelasan mengenai Hak dan Kewajiban Pasien sesuai dengan regulasi yang berlaku. Saya berkomitmen untuk memberikan informasi medis yang jujur dan mematuhi peraturan tata tertib di klinik.';
    const wrapped2 = wrapText(section2Text, width - 2 * margin, fontSize, font);
    wrapped2.forEach(line => {
        page.drawText(line, {
            x: margin,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    });
    yPosition -= 5;

    // Section 3
    page.drawText('3. PELEPASAN INFORMASI (PRIVASI)', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 13;

    const section3Text = 'Saya memberi izin kepada pihak klinik untuk membuka informasi medis saya (diagnosis, hasil laboratorium, dsb) kepada:';
    const wrapped3 = wrapText(section3Text, width - 2 * margin, fontSize, font);
    wrapped3.forEach(line => {
        page.drawText(line, {
            x: margin,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    });

    // Bullet points for section 3
    page.drawText('• Pihak asuransi atau penjamin biaya kesehatan saya.', {
        x: margin + 15,
        y: yPosition,
        size: fontSize,
        font: font,
    });
    yPosition -= 13;

    page.drawText('• Fasilitas kesehatan rujukan jika diperlukan penanganan lebih lanjut.', {
        x: margin + 15,
        y: yPosition,
        size: fontSize,
        font: font,
    });
    yPosition -= 18;

    // Section 4 - BARANG BERHARGA
    page.drawText('4. BARANG BERHARGA', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 13;

    const section4Text = 'Saya memahami bahwa klinik tidak bertanggung jawab atas kehilangan atau kerusakan barang pribadi/berharga yang saya bawa ke lingkungan klinik.';
    const wrapped4 = wrapText(section4Text, width - 2 * margin, fontSize, font);
    wrapped4.forEach(line => {
        page.drawText(line, {
            x: margin,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    });
    yPosition -= 5;

    // Section 5 - TANGGUNG JAWAB PEMBAYARAN
    page.drawText('5. TANGGUNG JAWAB PEMBAYARAN', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 13;

    const section5Text = 'Saya bersedia melunasi seluruh biaya perawatan yang timbul sesuai dengan tarif yang berlaku, baik secara mandiri maupun melalui mekanisme penjaminan (BPJS/Asuransi) yang telah disepakati.';
    const wrapped5 = wrapText(section5Text, width - 2 * margin, fontSize, font);
    wrapped5.forEach(line => {
        page.drawText(line, {
            x: margin,
            y: yPosition,
            size: fontSize,
            font: font,
        });
        yPosition -= 13;
    });
    yPosition -= 5;

    // PENGESAHAN
    page.drawText('PENGESAHAN', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 13;

    page.drawText('Demikian persetujuan ini saya berikan dalam keadaan sadar dan tanpa paksaan.', {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: font,
    });
    yPosition -= 20;

    // Date and Time
    const now = new Date();
    const currentDay = now.toLocaleDateString('id-ID', { weekday: 'long' });
    const currentDate = now.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
    const currentTime = now.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit'
    });

    const dateTimeText = `Dibuat pada ${currentDay}, ${currentDate}  Jam: ${currentTime}`;
    page.drawText(dateTimeText, {
        x: margin,
        y: yPosition,
        size: fontSize,
        font: fontBold,
    });
    yPosition -= 25;

    // Signature section
    const signatureAreaX = width - margin - 150;
    const signatureAreaWidth = 150;

    const labelYPosition = yPosition;

    yPosition -= 70;

    // Embed signature image first
    if (signatureDataUrl) {
        try {
            const signatureImageBytes = await fetch(signatureDataUrl).then(res => res.arrayBuffer());
            const signatureImage = await pdfDoc.embedPng(signatureImageBytes);
            const signatureDims = signatureImage.scale(0.3);

            // Center signature in the area
            const signatureX = signatureAreaX + (signatureAreaWidth - signatureDims.width) / 2;

            page.drawImage(signatureImage, {
                x: signatureX,
                y: yPosition,
                width: signatureDims.width,
                height: signatureDims.height,
            });
        } catch (error) {
            console.error('Error embedding signature:', error);
        }
    }

    yPosition -= 10;

    // Draw patient name (without parentheses)
    const nameText = patientData.nama;
    const maxNameWidth = 200;
    const nameWidth = font.widthOfTextAtSize(nameText, fontSize);

    if (nameWidth > maxNameWidth) {
        // Wrap name to multiple lines
        const wrappedName = wrapText(nameText, maxNameWidth, fontSize, font);
        wrappedName.forEach((line, index) => {
            const lineWidth = font.widthOfTextAtSize(line, fontSize);
            const centeredX = signatureAreaX + (signatureAreaWidth - lineWidth) / 2;
            page.drawText(line, {
                x: centeredX,
                y: yPosition - (index * 12),
                size: fontSize,
                font: font,
            });
        });
    } else {
        // Center single line name
        const centeredNameX = signatureAreaX + (signatureAreaWidth - nameWidth) / 2;
        page.drawText(nameText, {
            x: centeredNameX,
            y: yPosition,
            size: fontSize,
            font: font,
        });
    }

    // Draw label text on top (after signature and name)
    const labelText = 'Pasien / Penanggung Jawab';
    const labelWidth = font.widthOfTextAtSize(labelText, fontSize);
    const centeredLabelX = signatureAreaX + (signatureAreaWidth - labelWidth) / 2;

    page.drawText(labelText, {
        x: centeredLabelX,
        y: labelYPosition,
        size: fontSize,
        font: font,
    });

    // Save the PDF
    const pdfBytes = await pdfDoc.save();
    const blob = new Blob([pdfBytes as any], { type: 'application/pdf' });
    return blob;
}

function wrapText(text: string, maxWidth: number, fontSize: number, font: any): string[] {
    const words = text.split(' ');
    const lines: string[] = [];
    let currentLine = '';

    words.forEach(word => {
        const testLine = currentLine + (currentLine ? ' ' : '') + word;
        const testWidth = font.widthOfTextAtSize(testLine, fontSize);

        if (testWidth > maxWidth && currentLine) {
            lines.push(currentLine);
            currentLine = word;
        } else {
            currentLine = testLine;
        }
    });

    if (currentLine) {
        lines.push(currentLine);
    }

    return lines;
}
