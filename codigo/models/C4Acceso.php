<?php
namespace app\models;


class C4Acceso
{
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

    public static function ambito($uid, $permisos = ['L','C','G'])
    {
        if (!$uid) return '0=1';
        return ['or', ['usuario_id'=>$uid,'grupo_id'=>null], ['grupo_id'=>self::grupos($uid,$permisos)]];
    }

    public static function permite($m, $uid, $permisos = ['L','C','G'])
    {
        if (!$uid) return false;
        if ($m->grupo_id === null) return (int)$m->usuario_id === (int)$uid;
        return in_array(GrupoMiembro::permisoEnGrupo($m->grupo_id, $uid), $permisos, true);
    }
}
