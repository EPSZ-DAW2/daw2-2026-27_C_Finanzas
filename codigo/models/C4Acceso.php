<?php
namespace app\models;


/**
 * Métodos auxiliares para el acceso a datos personales y de grupo.
 *
 * L corresponde a lectura, C a colaboración y G a gestión.
 * Los permisos de grupo se consultan mediante los métodos comunes de GrupoMiembro.
 */
class C4Acceso
{
    /**
     * Obtiene los identificadores de los grupos con los permisos solicitados.
     *
     * Los casos habituales usan el permiso mínimo de GrupoMiembro; otras combinaciones
     * se filtran por el permiso exacto para no incluir niveles no solicitados.
     *
     * @param int|string|null $uid Identificador del usuario.
     * @param string[] $permisos Permisos de grupo admitidos.
     * @return int[] Identificadores de los grupos autorizados.
     */
    public static function grupos($uid, $permisos = ['L','C','G'])
    {
        if (!$uid) return [];
        if ($permisos === ['L','C','G']) return GrupoMiembro::idsGruposDelUsuario($uid);
        if ($permisos === ['C','G']) return GrupoMiembro::idsGruposDelUsuario($uid, GrupoMiembro::PERMISO_COLABORADOR);
        if ($permisos === ['G']) return GrupoMiembro::idsGruposDelUsuario($uid, GrupoMiembro::PERMISO_GESTOR);
        $ids = [];
        // Restar los niveles superiores si no forman parte del conjunto solicitado.
        foreach (['L','C','G'] as $nivel) {
            if (!in_array($nivel, $permisos, true)) continue;
            $actual = GrupoMiembro::idsGruposDelUsuario($uid, $nivel);
            foreach ($actual as $id) {
                if (GrupoMiembro::permisoEnGrupo($id, $uid) === $nivel) $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Construye una condición de consulta para el ámbito autorizado.
     *
     * Incluye los registros personales del usuario y los de sus grupos autorizados.
     * Si no hay usuario, devuelve una condición siempre falsa para no exponer datos.
     *
     * @param int|string|null $uid Identificador del usuario.
     * @param string[] $permisos Permisos de grupo admitidos.
     * @return array|string Condición para una consulta Yii2.
     */
    public static function ambito($uid, $permisos = ['L','C','G'])
    {
        if (!$uid) return '0=1';
        return ['or', ['usuario_id'=>$uid,'grupo_id'=>null], ['grupo_id'=>self::grupos($uid,$permisos)]];
    }

    /**
     * Comprueba el acceso de un usuario a un registro concreto.
     *
     * En el ámbito personal se exige ser el titular; en el compartido se comprueba
     * el permiso efectivo del usuario en el grupo.
     *
     * @param \yii\db\ActiveRecord $m Modelo que contiene usuario_id y grupo_id.
     * @param int|string|null $uid Identificador del usuario.
     * @param string[] $permisos Permisos de grupo admitidos.
     * @return bool True si el usuario está autorizado.
     */
    public static function permite($m, $uid, $permisos = ['L','C','G'])
    {
        if (!$uid) return false;
        if ($m->grupo_id === null) return (int)$m->usuario_id === (int)$uid;
        return in_array(GrupoMiembro::permisoEnGrupo($m->grupo_id, $uid), $permisos, true);
    }
}
