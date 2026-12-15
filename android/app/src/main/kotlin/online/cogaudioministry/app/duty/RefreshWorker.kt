package online.cogaudioministry.app.duty

import android.content.Context
import android.os.UserManager
import androidx.work.BackoffPolicy
import androidx.work.Constraints
import androidx.work.ExistingPeriodicWorkPolicy
import androidx.work.ExistingWorkPolicy
import androidx.work.NetworkType
import androidx.work.OneTimeWorkRequestBuilder
import androidx.work.PeriodicWorkRequestBuilder
import androidx.work.WorkManager
import androidx.work.Worker
import androidx.work.WorkerParameters
import online.cogaudioministry.app.arrival.Arrivals
import java.util.concurrent.TimeUnit
import kotlin.random.Random

/** Gets new duties in the background, when there is internet. */
class RefreshWorker(context: Context, parameters: WorkerParameters) : Worker(context, parameters) {
    override fun doWork(): Result {
        val answered = DutyAlarm.of(applicationContext).refresh()
        // Church arrival alerts: which churches to watch. Never changes how the duties are fetched.
        try {
            Arrivals.of(applicationContext).refresh()
        } catch (_: Exception) {
        }
        return again(answered)
    }

    private fun again(answered: Boolean): Result = when {
        answered -> Result.success()
        // Busy or offline after all. The next regular one comes within hours anyway.
        runAttemptCount < TRIES -> Result.retry()
        else -> Result.success()
    }

    companion object {
        private const val EVERY = "refresh-duties"
        private const val ONCE = "refresh-duties-now"
        private const val TRIES = 3
        private val online = Constraints.Builder().setRequiredNetworkType(NetworkType.CONNECTED).build()

        /** Every few hours from now on. The first one at a random moment, so not all phones ask at the same time. */
        fun start(context: Context) = with(WorkManager.getInstance(context)) {
            enqueueUniquePeriodicWork(
                EVERY,
                ExistingPeriodicWorkPolicy.KEEP,
                PeriodicWorkRequestBuilder<RefreshWorker>(4, TimeUnit.HOURS, 1, TimeUnit.HOURS)
                    .setInitialDelay(Random.nextLong(120), TimeUnit.MINUTES)
                    .setBackoffCriteria(BackoffPolicy.EXPONENTIAL, 2, TimeUnit.MINUTES)
                    .setConstraints(online)
                    .build(),
            )
        }

        /** As soon as there is internet. Does nothing while the alarm is off, or before the first unlock after a restart. */
        fun now(context: Context) {
            if (!DutyAlarm.of(context).isOn || !context.getSystemService(UserManager::class.java).isUserUnlocked) return
            start(context)
            WorkManager.getInstance(context).enqueueUniqueWork(
                ONCE,
                ExistingWorkPolicy.REPLACE,
                OneTimeWorkRequestBuilder<RefreshWorker>()
                    .setBackoffCriteria(BackoffPolicy.EXPONENTIAL, 2, TimeUnit.MINUTES)
                    .setConstraints(online)
                    .build(),
            )
        }

        fun stop(context: Context) = with(WorkManager.getInstance(context)) {
            cancelUniqueWork(EVERY)
            cancelUniqueWork(ONCE)
        }
    }
}
