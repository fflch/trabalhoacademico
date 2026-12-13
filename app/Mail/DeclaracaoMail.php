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

class DeclaracaoMail extends Mailable
{
    use Queueable, SerializesModels;

    public $agendamento;
    public $professor;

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
        if($this->professor->prof_externo_id != null){
            return $this->professor->prof_externo->email ?? null;
        }

        if($this->professor->n_usp != null){
            return Pessoa::retornarEmailUsp($this->professor->n_usp);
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
        $subject = "Declaração de Participação da Defesa de {$this->agendamento->user->name}";
        //Busca as informações necessárias para gerar o convite que será anexado
        $professores = Banca::where('agendamento_id',$this->agendamento->id)->orderBy('presidente','desc')->get();
        //Verifica, caso seja professor externo, para alterar a variável a ser usada no pdf
        $agendamento = $this->agendamento;
        $externo = $this->professor->prof_externo_id != null;
        $professor = $externo ? $this->professor->prof_externo : $this->professor;

        $nome = $externo
            ? ($professor->nome ?? null)
            : (Pessoa::dump($this->professor->n_usp)['nompes'] ?? null);

        $configs = Config::configDeclaracao($this->agendamento, $this->agendamento->user->name, $nome);
        $pdf = PDF::loadView("pdfs.documentos_bancas.declaracao", compact(['agendamento','professores','professor','configs']));

        return $this->view('emails.declaracao')
            ->to($this->recipientEmail())
            ->subject($subject)
            ->attachData($pdf->output(), ($nome ?? 'declaracao').".pdf")
            ->with([
                'agendamento' => $this->agendamento,
                'professor' => $professor,
            ]);
    }
}
