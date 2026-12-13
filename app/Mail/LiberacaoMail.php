<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\Agendamento;
use App\Models\Banca;
use App\Models\ProfExterno;
use App\Models\File;
use App\Models\Config;
use Uspdev\Replicado\Pessoa;
use PDF;
use Illuminate\Support\Facades\URL;

class LiberacaoMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(Agendamento $agendamento, Banca $professor)
    {   
        $this->agendamento = $agendamento;
        $this->professor = $professor;
    }

    /**
     * Retorna o e-mail do destinatário ou null quando não há como enviar.
     */
    public function recipientEmail(): ?string
    {
        if($this->professor->n_usp != null){
            return Pessoa::retornarEmailUsp($this->professor->n_usp);
        }

        if($this->professor->prof_externo_id != null){
            return $this->professor->prof_externo->email ?? null;
        }

        return null;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $subject = "Agendamento da Defesa de {$this->agendamento->user->name}";
        //Busca o arquivo do trabalho para enviar por anexo
        $url = URL::temporarySignedRoute('acesso_autorizado', now()->addDays(730), [
            'file_id'   => $this->agendamento->files()->first()->id,
            'agendamento_id' => $this->agendamento->id
        ]);
        //Busca as informações necessárias para gerar o convite que será anexado
        $configs = Config::orderbyDesc('created_at')->first();
        $professores = Banca::where('agendamento_id',$this->agendamento->id)->orderBy('presidente','desc')->get();
        //Verifica, caso seja professor externo, para alterar a variável a ser usada no pdf
        $agendamento = $this->agendamento;
        $externo = $this->professor->n_usp == null;
        $professor = $externo ? $this->professor->prof_externo : $this->professor;

        $nome = $externo
            ? ($professor->nome ?? null)
            : (Pessoa::dump($this->professor->n_usp)['nompes'] ?? null);

        $pdf = PDF::loadView("pdfs.documentos_bancas.oficio", compact(['agendamento','professores','professor','configs']));

        return $this->view('emails.liberacao')
            ->to($this->recipientEmail())
            ->subject($subject)
            ->attachData($pdf->output(), ($nome ?? 'oficio').".pdf")
            ->with([
                'agendamento' => $this->agendamento,
                'professor' => $professor,
                'url' => $url,
            ]);
    }
}
