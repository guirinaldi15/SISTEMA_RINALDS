<?php

namespace App\Livewire\Usuario;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class UsuarioDelete extends Component
{
    public User $usuario;

    public function mount(int $id): void
    {
        $this->usuario =
            User::findOrFail($id);
    }

public function excluir()
{
    if ((int) Auth::id() === (int) $this->usuario->id) {
        session()->flash('error', 'Você não pode excluir seu próprio usuário.');

        return redirect()->route('usuarios.index');
    }

    try {
        $excluido = DB::transaction(function () {
            $usuario = User::query()
                ->whereKey($this->usuario->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (DB::table('estornos')->where('usuario_id', $usuario->id)->exists()) {
                return false;
            }

            $usuario->delete();

            return true;
        }, 3);
    } catch (QueryException $exception) {
        // MySQL 1451 indica exclusão impedida por um registro vinculado.
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1451) {
            throw $exception;
        }

        session()->flash(
            'error',
            'Este usuário possui registros vinculados. Desative a conta para preservar o histórico.'
        );

        return redirect()->route('usuarios.index');
    }

    if (!$excluido) {
        session()->flash(
            'error',
            'Este usuário registrou estornos. Desative a conta para preservar o histórico financeiro.'
        );

        return redirect()->route('usuarios.index');
    }

    session()->flash('success', 'Usuário excluído com sucesso.');

    return redirect()->route('usuarios.index');
}

    public function render()
    {
        return view(
            'livewire.usuario.usuario-delete'
        );
    }
}
