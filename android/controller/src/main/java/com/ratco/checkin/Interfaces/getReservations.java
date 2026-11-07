package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.Reservation;

import java.util.List;

public interface getReservations {
    void onSuccess(List<Reservation> reservations);
    void onFailed(String error);
}
