package online.cogaudioministry.app.alarm

import android.content.Context
import android.media.AudioAttributes
import android.media.MediaPlayer
import android.media.RingtoneManager
import android.os.Build
import android.os.VibrationAttributes
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import android.provider.Settings
import android.util.Log

/** The phone's own alarm sound, and vibration. Starting or stopping twice does no harm. */
class RingingSound(private val context: Context) {
    private var player: MediaPlayer? = null

    private val vibrator: Vibrator = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
        context.getSystemService(VibratorManager::class.java).defaultVibrator
    } else {
        @Suppress("DEPRECATION")
        context.getSystemService(Vibrator::class.java)
    }

    fun start() {
        vibrate()
        play()
    }

    fun stop() {
        vibrator.cancel()
        player?.release()
        player = null
    }

    /** Alarm volume, so silent mode does not matter. Tries the next sound when the phone cannot play one. */
    private fun play() {
        if (player != null) return
        val sounds = listOf(RingtoneManager.TYPE_ALARM, RingtoneManager.TYPE_RINGTONE, RingtoneManager.TYPE_NOTIFICATION)
            .mapNotNull { type -> runCatching { RingtoneManager.getActualDefaultRingtoneUri(context, type) }.getOrNull() }
        // After a restart, before the first unlock, only Android's own copy of the alarm sound can be read.
        for (uri in sounds + Settings.System.DEFAULT_ALARM_ALERT_URI) {
            val candidate = MediaPlayer()
            try {
                candidate.setAudioAttributes(alarm)
                candidate.setDataSource(context, uri)
                candidate.isLooping = true
                candidate.prepare()
                candidate.start()
                player = candidate
                return
            } catch (problem: Exception) {
                candidate.release()
                Log.w(TAG, "Cannot play $uri", problem)
            }
        }
        Log.e(TAG, "This phone has no sound to play")
    }

    private fun vibrate() {
        val beat = VibrationEffect.createWaveform(longArrayOf(0, 700, 700), 0)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
            vibrator.vibrate(beat, VibrationAttributes.createForUsage(VibrationAttributes.USAGE_ALARM))
        } else {
            @Suppress("DEPRECATION")
            vibrator.vibrate(beat, alarm)
        }
    }

    private companion object {
        const val TAG = "CogAudioAlarm"
        val alarm: AudioAttributes = AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_ALARM)
            .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
            .build()
    }
}
