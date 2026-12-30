<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Términos y privacidad · Wooperland</title>
    <link href="https://fonts.googleapis.com/css2?family=Happy+Monkey&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/terms.js'])
</head>
<body>
    <main class="legal-page">
        <div class="top-actions">
            <a href="/" class="text-button">← <span data-i18n="termsBack">Volver a Wooperland</span></a>
            <select id="terms-language" aria-label="Idioma">
                <option value="es">ES</option><option value="en">EN</option><option value="pt">PT</option>
            </select>
        </div>
        <p class="eyebrow" data-i18n="termsEyebrow">INFORMACIÓN PARA FAMILIAS</p>
        <h1 data-i18n="termsAndPrivacy">Términos y privacidad</h1>
        <p data-i18n="termsIntro">Wooperland ofrece actividades educativas para uso familiar. La cuenta la crea y administra un adulto responsable, quien acepta estos términos antes de registrarse y gestiona los perfiles infantiles.</p>
        <h2 data-i18n="termsDataTitle">Datos que usamos</h2>
        <p data-i18n="termsDataBody">La cuenta adulta guarda nombre, apellido, correo y contraseña cifrada mediante hash. Cada perfil infantil guarda únicamente apodo, avatar, descripción breve, diamantes y progreso de aprendizaje. No pedimos fecha de nacimiento ni correo de los niños.</p>
        <h2 data-i18n="termsSecurityTitle">Seguridad y uso</h2>
        <p data-i18n="termsSecurityBody">El adulto protege el área familiar con un PIN numérico de seis dígitos almacenado con hash. El progreso se usa para mostrar resultados agregados al tutor y no se publican respuestas individuales en el resumen familiar.</p>
        <h2 data-i18n="termsExternalTitle">Servicios externos</h2>
        <p data-i18n="termsExternalBody">Las imágenes pueden almacenarse en Cloudinary y los correos de recuperación se envían con la API de Gmail cuando la instalación está configurada. Estos proveedores reciben únicamente los datos necesarios para la función solicitada.</p>
        <h2 data-i18n="termsReviewTitle">Revisión pendiente</h2>
        <p data-i18n="termsReviewBody">Este texto es una descripción funcional del producto, no asesoría jurídica. Antes del lanzamiento público en Colombia, el responsable del servicio debe revisar y completar los términos, la política de tratamiento de datos y los canales de contacto conforme a la normativa aplicable.</p>
    </main>
</body>
</html>
