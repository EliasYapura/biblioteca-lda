import 'package:flutter/material.dart';
import 'package:shadcn_ui/shadcn_ui.dart';
import 'package:skeletonizer/skeletonizer.dart';

/// Esqueletos de carga de la aplicación.
///
/// En lugar de un indicador giratorio centrado, cada listado muestra la silueta de lo
/// que está por aparecer. El salto visual al llegar los datos es mucho menor, y la
/// pantalla no se ve vacía mientras tanto.
///
/// Se usa `Skeletonizer.zone`, que sombrea únicamente los [Bone]: así la silueta
/// reproduce la estructura real de cada tarjeta en lugar de ser un rectángulo.
class EsqueletoListaLibros extends StatelessWidget {
  const EsqueletoListaLibros({this.cantidad = 4, super.key});

  final int cantidad;

  @override
  Widget build(BuildContext context) => Skeletonizer.zone(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < cantidad; i++)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: ShadCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Bone.text(words: 3, fontSize: 16),
                  const SizedBox(height: 8),
                  const Bone.text(words: 2, fontSize: 13),
                  const SizedBox(height: 14),
                  Row(
                    children: const [
                      Bone(width: 96, height: 18, borderRadius: _redondeo),
                      SizedBox(width: 10),
                      Bone(width: 70, height: 14, borderRadius: _redondeo),
                    ],
                  ),
                ],
              ),
            ),
          ),
      ],
    ),
  );
}

/// Silueta de las tarjetas de préstamo y de reserva, que son más altas porque llevan
/// fecha, insignias y una acción.
class EsqueletoListaOperaciones extends StatelessWidget {
  const EsqueletoListaOperaciones({this.cantidad = 2, super.key});

  final int cantidad;

  @override
  Widget build(BuildContext context) => Skeletonizer.zone(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (var i = 0; i < cantidad; i++)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: ShadCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: const [
                  Bone.text(words: 3, fontSize: 16),
                  SizedBox(height: 8),
                  Bone.text(words: 2, fontSize: 13),
                  SizedBox(height: 14),
                  Bone(
                    width: double.infinity,
                    height: 44,
                    borderRadius: _redondeoCaja,
                  ),
                  SizedBox(height: 14),
                  Bone.button(width: double.infinity),
                ],
              ),
            ),
          ),
      ],
    ),
  );
}

/// Silueta del panel de inicio: la tarjeta de cupo y las dos que la siguen.
class EsqueletoPanel extends StatelessWidget {
  const EsqueletoPanel({super.key});

  @override
  Widget build(BuildContext context) => Skeletonizer.zone(
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        ShadCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: const [
              Bone.text(words: 3, fontSize: 16),
              SizedBox(height: 14),
              Bone(
                width: double.infinity,
                height: 6,
                borderRadius: _redondeo,
              ),
              SizedBox(height: 14),
              Bone.text(words: 4, fontSize: 13),
            ],
          ),
        ),
        const SizedBox(height: 12),
        for (var i = 0; i < 2; i++)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: ShadCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: const [
                  Bone.text(words: 2, fontSize: 13),
                  SizedBox(height: 10),
                  Bone.text(words: 4, fontSize: 16),
                  SizedBox(height: 12),
                  Bone.button(width: double.infinity),
                ],
              ),
            ),
          ),
      ],
    ),
  );
}

const BorderRadius _redondeo = BorderRadius.all(Radius.circular(999));
const BorderRadius _redondeoCaja = BorderRadius.all(Radius.circular(8));
