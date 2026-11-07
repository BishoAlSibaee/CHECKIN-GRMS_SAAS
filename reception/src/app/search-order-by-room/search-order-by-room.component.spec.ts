import { async, ComponentFixture, TestBed } from '@angular/core/testing';

import { SearchOrderByRoomComponent } from './search-order-by-room.component';

describe('SearchOrderByRoomComponent', () => {
  let component: SearchOrderByRoomComponent;
  let fixture: ComponentFixture<SearchOrderByRoomComponent>;

  beforeEach(async(() => {
    TestBed.configureTestingModule({
      declarations: [ SearchOrderByRoomComponent ]
    })
    .compileComponents();
  }));

  beforeEach(() => {
    fixture = TestBed.createComponent(SearchOrderByRoomComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
