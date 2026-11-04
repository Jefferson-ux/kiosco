<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Generador de QR</title>
</head>
<body>
  <input type="text" id="code" placeholder="EMP-26203" value="EMP-26203">
  <button id="gen">Generar</button>
  <div id="qr" style="margin-top:16px"></div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    const qr = new QRCode(document.getElementById("qr"), { width: 220, height: 220 });
    const draw = () => {
      const v = document.getElementById("code").value.trim();
      if (v) qr.makeCode(v);
    };
    document.getElementById("gen").onclick = draw;
    document.getElementById("code").addEventListener("input", draw);
    draw();
  </script>
</body>
</html>