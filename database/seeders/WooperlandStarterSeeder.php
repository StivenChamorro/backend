<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Level;
use App\Models\Question;
use App\Models\Topic;
use Illuminate\Database\Seeder;

class WooperlandStarterSeeder extends Seeder
{
    public function run(): void
    {
        $topic = Topic::firstOrCreate(
            ['name' => 'Astronomía'],
            [
                'description' => 'Acompaña a Wooper a explorar planetas, estrellas y los misterios del universo.',
                'status' => 'published',
            ]
        );
        $levels = collect([
            ['name' => 'Explorador espacial', 'sequence' => 1, 'difficulty' => 'easy'],
            ['name' => 'Astronauta curioso', 'sequence' => 2, 'difficulty' => 'medium'],
            ['name' => 'Cosmonauta experto', 'sequence' => 3, 'difficulty' => 'hard'],
        ])->map(fn ($level) => Level::firstOrCreate(
            ['topic_id' => $topic->id, 'sequence' => $level['sequence']],
            $level + ['score' => 150, 'status' => 'published']
        ));

        foreach ($this->questions() as $index => $data) {
            $level = $levels[intdiv($index, 10)];
            $question = Question::firstOrCreate(
                ['question' => $data['question'], 'level_id' => $level->id],
                [
                    'correct_answer' => $data['correct'],
                    'score' => 10,
                    'clue' => $data['clues'][0],
                    'clues' => $data['clues'],
                    'explanation' => $data['explanation'],
                    'status' => 'published',
                ]
            );

            if ($question->wasRecentlyCreated) {
                foreach ($data['answers'] as $answerIndex => $answerText) {
                    Answer::create([
                        'question_id' => $question->id,
                        'answer' => $answerText,
                        'option' => 'option'.($answerIndex + 1),
                    ]);
                }
            }
        }
    }

    private function questions(): array
    {
        return [
            ['question' => '¿Qué estrella ilumina la Tierra durante el día?', 'correct' => 'El Sol', 'answers' => ['La Luna', 'El Sol', 'Marte', 'Saturno'], 'clues' => ['Es una estrella cercana.', 'Está en el centro de nuestro sistema planetario.', 'Su energía nos da luz y calor.', 'Es la estrella más próxima a la Tierra.', 'Su nombre empieza con S.'], 'explanation' => 'El Sol es la estrella más cercana a la Tierra y su luz ilumina nuestros días.'],
            ['question' => '¿Qué planeta es conocido como el planeta rojo?', 'correct' => 'Marte', 'answers' => ['Venus', 'Marte', 'Júpiter', 'Neptuno'], 'clues' => ['Es un planeta rocoso.', 'Su superficie contiene óxido de hierro.', 'Está después de la Tierra al alejarse del Sol.', 'Su color rojizo se aprecia desde nuestro planeta.', 'Su nombre empieza con M.'], 'explanation' => 'El óxido de hierro de su superficie le da el tono rojizo por el que se conoce.'],
            ['question' => '¿Cuál es el satélite natural de la Tierra?', 'correct' => 'La Luna', 'answers' => ['Europa', 'La Luna', 'Fobos', 'Titán'], 'clues' => ['Es un cuerpo que orbita un planeta.', 'Acompaña a la Tierra en su viaje alrededor del Sol.', 'Su gravedad influye en las mareas.', 'La vemos cambiar de fase durante el mes.', 'Su nombre comienza con L.'], 'explanation' => 'La Luna es el único satélite natural de la Tierra.'],
            ['question' => '¿Qué forma tiene aproximadamente la Tierra?', 'correct' => 'Esférica', 'answers' => ['Cuadrada', 'Plana', 'Esférica', 'Triangular'], 'clues' => ['Es un cuerpo tridimensional.', 'Se parece a una pelota.', 'Su superficie tiene montañas y océanos.', 'Es ligeramente achatada en los polos.', 'Empieza con la letra E.'], 'explanation' => 'La Tierra es casi esférica, aunque está un poco achatada en los polos.'],
            ['question' => '¿Cuántos planetas tiene el sistema solar?', 'correct' => 'Ocho', 'answers' => ['Seis', 'Siete', 'Ocho', 'Nueve'], 'clues' => ['Es un número mayor que siete.', 'Plutón no cuenta como planeta principal.', 'Mercurio, Venus, Tierra y Marte son parte del grupo.', 'Júpiter, Saturno, Urano y Neptuno lo completan.', 'Es el número 8 escrito con letras.'], 'explanation' => 'El sistema solar tiene ocho planetas; Plutón está clasificado como planeta enano.'],
            ['question' => '¿Qué planeta es famoso por sus anillos?', 'correct' => 'Saturno', 'answers' => ['Mercurio', 'Tierra', 'Saturno', 'Marte'], 'clues' => ['Es un gigante gaseoso.', 'Sus anillos están hechos de hielo y roca.', 'Es el sexto planeta desde el Sol.', 'Sus anillos son los más brillantes y visibles.', 'Su nombre empieza con S.'], 'explanation' => 'Aunque otros planetas también tienen anillos, los de Saturno son especialmente grandes y visibles.'],
            ['question' => '¿En qué dirección vemos salir el Sol?', 'correct' => 'Este', 'answers' => ['Norte', 'Este', 'Oeste', 'Sur'], 'clues' => ['Es uno de los puntos cardinales.', 'Es la dirección opuesta al oeste.', 'La Tierra gira de oeste a este.', 'Por allí comienza la mañana.', 'Tiene cuatro letras y empieza con E.'], 'explanation' => 'La rotación de la Tierra hace que el Sol parezca salir por el este.'],
            ['question' => '¿De qué están formadas principalmente las estrellas?', 'correct' => 'Gas muy caliente', 'answers' => ['Hielo', 'Roca sólida', 'Gas muy caliente', 'Agua líquida'], 'clues' => ['No son superficies sólidas como un planeta rocoso.', 'Contienen principalmente hidrógeno y helio.', 'Su materia alcanza temperaturas enormes.', 'En su interior ocurre fusión nuclear.', 'Son enormes esferas brillantes de gas.'], 'explanation' => 'Las estrellas son grandes esferas de gas caliente que producen energía mediante fusión nuclear.'],
            ['question' => '¿Cuál es el planeta más cercano al Sol?', 'correct' => 'Mercurio', 'answers' => ['Venus', 'Tierra', 'Mercurio', 'Marte'], 'clues' => ['Es un planeta pequeño y rocoso.', 'Su órbita está dentro de la de Venus.', 'Es el primero al contar desde el Sol.', 'Su superficie tiene muchos cráteres.', 'Empieza con M y termina con io.'], 'explanation' => 'Mercurio recorre la órbita más cercana al Sol.'],
            ['question' => '¿Cuál es el planeta más grande del sistema solar?', 'correct' => 'Júpiter', 'answers' => ['Tierra', 'Júpiter', 'Saturno', 'Urano'], 'clues' => ['Es un gigante gaseoso.', 'Tiene una gran tormenta visible desde hace siglos.', 'Es más grande que todos los otros planetas.', 'Su nombre también identifica al rey de los dioses romanos.', 'Empieza con J.'], 'explanation' => 'Júpiter es el planeta más grande del sistema solar y tiene una enorme tormenta llamada la Gran Mancha Roja.'],
            ['question' => '¿Cómo se llama nuestra galaxia?', 'correct' => 'Vía Láctea', 'answers' => ['Andrómeda', 'Vía Láctea', 'Sombrero', 'Triángulo'], 'clues' => ['Es un conjunto enorme de estrellas.', 'El sistema solar se encuentra dentro de ella.', 'Su nombre recuerda una banda clara en el cielo nocturno.', 'Es una galaxia espiral barrada.', 'Su nombre tiene dos palabras y empieza con V.'], 'explanation' => 'La Tierra y el sistema solar forman parte de la galaxia llamada Vía Láctea.'],
            ['question' => '¿De qué están hechos principalmente los cometas?', 'correct' => 'Hielo, polvo y roca', 'answers' => ['Hielo, polvo y roca', 'Hierro fundido', 'Gas de oxígeno', 'Agua líquida'], 'clues' => ['Es un cuerpo pequeño que viaja alrededor del Sol.', 'Su material puede formar una cola al calentarse.', 'Combina materiales congelados con polvo.', 'También contiene fragmentos rocosos.', 'No es una estrella ni un planeta.'], 'explanation' => 'Los cometas contienen hielo, polvo y roca; al acercarse al Sol pueden desarrollar una cola.'],
            ['question' => '¿Qué telescopio espacial tomó imágenes del espacio profundo?', 'correct' => 'Hubble', 'answers' => ['Kepler', 'Hubble', 'Galileo', 'Vostok'], 'clues' => ['Es un observatorio que orbita la Tierra.', 'Fue lanzado en 1990.', 'Lleva el apellido de un astrónomo famoso.', 'Ha observado galaxias muy lejanas.', 'Su nombre empieza con H.'], 'explanation' => 'El telescopio espacial Hubble observa el universo desde fuera de la atmósfera terrestre.'],
            ['question' => '¿Qué es un agujero negro?', 'correct' => 'Una región de gravedad extrema', 'answers' => ['Una región de gravedad extrema', 'Un planeta sin luz', 'Una nube de hielo', 'Una estrella pequeña'], 'clues' => ['No es un túnel vacío en el espacio.', 'Se forma cuando mucha masa se concentra en una región.', 'Su atracción gravitatoria es extraordinaria.', 'Ni siquiera la luz puede escapar de su interior.', 'Es una región del espacio con gravedad extrema.'], 'explanation' => 'Un agujero negro concentra tanta masa que su gravedad impide que la luz escape.'],
            ['question' => '¿Qué planeta gira tan despacio que su día dura más que su año?', 'correct' => 'Venus', 'answers' => ['Marte', 'Venus', 'Júpiter', 'Neptuno'], 'clues' => ['Es un planeta rocoso vecino de la Tierra.', 'Su rotación tarda más que su traslación alrededor del Sol.', 'Gira en sentido contrario a la mayoría de los planetas.', 'Tiene una atmósfera muy densa y caliente.', 'Empieza con V.'], 'explanation' => 'Venus tarda cerca de 243 días terrestres en girar y cerca de 225 en completar una órbita.'],
            ['question' => '¿Qué es un exoplaneta?', 'correct' => 'Un planeta fuera del sistema solar', 'answers' => ['Un planeta fuera del sistema solar', 'Una luna de Júpiter', 'Una estrella joven', 'Un asteroide cercano'], 'clues' => ['Es un planeta que no pertenece a nuestro sistema.', 'Puede orbitar una estrella distinta del Sol.', 'Muchos se encuentran a años luz de distancia.', 'La palabra comienza con el prefijo “exo”.', 'Es un mundo que orbita otra estrella.'], 'explanation' => 'Los exoplanetas orbitan estrellas distintas del Sol.'],
            ['question' => '¿Cuánto tarda aproximadamente la luz del Sol en llegar a la Tierra?', 'correct' => 'Ocho minutos', 'answers' => ['Ocho segundos', 'Ocho minutos', 'Ocho horas', 'Ocho días'], 'clues' => ['La luz viaja muy rápido, pero el espacio es enorme.', 'El tiempo es menor que diez minutos.', 'No son segundos ni horas.', 'El valor aproximado es de 500 segundos.', 'Son dos palabras; la primera es ocho.'], 'explanation' => 'La luz solar tarda aproximadamente ocho minutos y veinte segundos en llegar a la Tierra.'],
            ['question' => '¿Quién fue la primera persona en viajar al espacio?', 'correct' => 'Yuri Gagarin', 'answers' => ['Neil Armstrong', 'Yuri Gagarin', 'Buzz Aldrin', 'John Glenn'], 'clues' => ['Fue un cosmonauta, no un astronauta estadounidense.', 'Su vuelo ocurrió en 1961.', 'Nació en la Unión Soviética.', 'Completó una órbita alrededor de la Tierra.', 'Su nombre tiene dos palabras y comienza con Y.'], 'explanation' => 'Yuri Gagarin realizó el primer vuelo espacial humano en 1961.'],
            ['question' => '¿Qué provoca principalmente las estaciones del año?', 'correct' => 'La inclinación del eje terrestre', 'answers' => ['La distancia a la Luna', 'La inclinación del eje terrestre', 'Las nubes', 'La velocidad de los vientos'], 'clues' => ['No se debe principalmente a qué tan lejos está la Tierra del Sol.', 'La Tierra gira sobre una línea imaginaria.', 'Esa línea no apunta siempre de la misma forma respecto al Sol.', 'El cambio modifica la cantidad de luz recibida en cada hemisferio.', 'La explicación incluye el eje inclinado de nuestro planeta.'], 'explanation' => 'La inclinación del eje terrestre cambia la luz solar que recibe cada hemisferio durante la órbita anual.'],
            ['question' => '¿Qué refleja la Luna para que podamos verla brillante?', 'correct' => 'La luz del Sol', 'answers' => ['La luz del Sol', 'Luz propia', 'La luz de Marte', 'Electricidad'], 'clues' => ['La Luna no produce luz como una estrella.', 'Una fuente luminosa ilumina su superficie.', 'La Tierra también recibe luz de esa misma fuente.', 'Su brillo visible cambia con las fases lunares.', 'Es la luz de la estrella de nuestro sistema.'], 'explanation' => 'La Luna refleja hacia nosotros la luz que recibe del Sol.'],
            ['question' => '¿Qué mide un año luz?', 'correct' => 'La distancia que recorre la luz en un año', 'answers' => ['La distancia que recorre la luz en un año', 'El tiempo de un año en otro planeta', 'La edad de una estrella', 'El brillo de una galaxia'], 'clues' => ['Aunque lleva la palabra “año”, no es una medida de tiempo.', 'Se usa para describir distancias enormes.', 'La luz recorre una distancia fija durante un año.', 'Los astrónomos la usan para hablar de estrellas lejanas.', 'Es la distancia recorrida por la luz en un año.'], 'explanation' => 'Un año luz es una unidad de distancia: cuánto viaja la luz en un año.'],
            ['question' => '¿Cómo se llama el punto de una órbita más cercano al Sol?', 'correct' => 'Perihelio', 'answers' => ['Afelio', 'Perihelio', 'Ecuador', 'Cenit'], 'clues' => ['Es un término para describir una órbita.', 'Se refiere a la menor distancia respecto al Sol.', 'Su opuesto se llama afelio.', 'Combina raíces griegas relacionadas con cerca y Sol.', 'Empieza con P.'], 'explanation' => 'El perihelio es el punto de la órbita donde un cuerpo está más cerca del Sol.'],
            ['question' => '¿Qué elemento es el componente principal del Sol?', 'correct' => 'Hidrógeno', 'answers' => ['Oxígeno', 'Hidrógeno', 'Carbono', 'Hierro'], 'clues' => ['Es el elemento químico más ligero.', 'Tiene un protón en su núcleo.', 'Al unirse en el interior solar libera energía.', 'Forma la mayor parte de la materia del Sol.', 'Su símbolo químico es H.'], 'explanation' => 'El hidrógeno es el elemento más abundante en el Sol y alimenta su fusión nuclear.'],
            ['question' => '¿Alrededor de qué planeta orbita Ganímedes, la luna más grande del sistema solar?', 'correct' => 'Júpiter', 'answers' => ['Marte', 'Júpiter', 'Saturno', 'Tierra'], 'clues' => ['Es una luna, no un planeta.', 'Su mundo anfitrión tiene muchas lunas conocidas.', 'Ese planeta es un gigante gaseoso.', 'Ganímedes es una de sus cuatro lunas galileanas.', 'Su nombre empieza con J.'], 'explanation' => 'Ganímedes es el satélite natural más grande de Júpiter y de todo el sistema solar.'],
            ['question' => '¿Qué planeta completa una vuelta sobre sí mismo en menos tiempo?', 'correct' => 'Júpiter', 'answers' => ['Tierra', 'Júpiter', 'Venus', 'Mercurio'], 'clues' => ['Un día de este planeta dura menos de diez horas.', 'Es un gigante gaseoso.', 'Su rápida rotación lo hace ensancharse un poco en el ecuador.', 'Gira más rápido que cualquier otro planeta.', 'Su nombre empieza con J.'], 'explanation' => 'Júpiter tiene el día más corto: completa una rotación en unas diez horas.'],
            ['question' => '¿Qué instrumento registra las vibraciones de un terremoto?', 'correct' => 'Sismógrafo', 'answers' => ['Barómetro', 'Sismógrafo', 'Termómetro', 'Anemómetro'], 'clues' => ['Se utiliza para estudiar movimientos del suelo.', 'Registra ondas que viajan por la Tierra.', 'No mide temperatura, presión ni viento.', 'Su registro ayuda a analizar terremotos.', 'Empieza con S.'], 'explanation' => 'Un sismógrafo registra las ondas sísmicas producidas por terremotos.'],
            ['question' => '¿Qué tipo de galaxia es la Vía Láctea?', 'correct' => 'Espiral barrada', 'answers' => ['Elíptica', 'Espiral barrada', 'Irregular', 'Circular plana'], 'clues' => ['Tiene brazos que rodean su centro.', 'En su centro hay una estructura alargada de estrellas.', 'No es elíptica ni irregular.', 'Su clasificación combina la forma espiral y una barra central.', 'Tiene dos palabras y termina con “barrada”.'], 'explanation' => 'La Vía Láctea es una galaxia espiral barrada.'],
            ['question' => '¿Qué nombre recibe la teoría del origen y expansión temprana del universo?', 'correct' => 'Big Bang', 'answers' => ['Big Bang', 'Gran Colapso', 'Nube Solar', 'Efecto Doppler'], 'clues' => ['Su nombre viene del inglés.', 'Describe un universo que comenzó en un estado muy caliente y denso.', 'No fue una explosión dentro de un espacio vacío.', 'Se relaciona con la expansión observada del universo.', 'Son dos palabras; la primera es “Big”.'], 'explanation' => 'El modelo del Big Bang explica cómo el universo se expandió desde un estado inicial muy caliente y denso.'],
            ['question' => '¿Por qué algunas estrellas parecen titilar desde la Tierra?', 'correct' => 'Por la atmósfera terrestre', 'answers' => ['Por la atmósfera terrestre', 'Porque se apagan y encienden', 'Por el movimiento de la Luna', 'Por sus planetas'], 'clues' => ['La estrella no suele cambiar su brillo de esa manera.', 'La luz atraviesa una capa de gases antes de llegar a nuestros ojos.', 'El aire en movimiento desvía ligeramente la luz.', 'El efecto se reduce al observar desde el espacio.', 'La causa está alrededor de la Tierra.'], 'explanation' => 'Las turbulencias de la atmósfera desvían la luz de las estrellas y hacen que parezca titilar.'],
            ['question' => '¿Qué objeto está en el centro del sistema solar?', 'correct' => 'El Sol', 'answers' => ['La Tierra', 'Júpiter', 'El Sol', 'La Luna'], 'clues' => ['Los planetas orbitan a su alrededor.', 'Es una estrella y contiene casi toda la masa del sistema.', 'Su gravedad mantiene las órbitas planetarias.', 'No es un planeta ni un satélite.', 'Es la misma estrella que ilumina nuestros días.'], 'explanation' => 'El Sol está en el centro del sistema solar y su gravedad mantiene a los planetas en órbita.'],
        ];
    }
}
